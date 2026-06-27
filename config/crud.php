<?php
require_once __DIR__ . '/functions.php';

function gc_module_options($field)
{
    if (!empty($field['choices']) && is_array($field['choices'])) {
        $options = [];
        foreach ($field['choices'] as $choice) {
            if (is_array($choice)) {
                $options[$choice['value']] = $choice['label'];
            } else {
                $options[$choice] = $choice;
            }
        }
        return $options;
    }

    if (!empty($field['source']) && is_array($field['source'])) {
        $source = $field['source'];
        $conn = gc_db();
        $table = $source['table'];
        $valueField = $source['value'];
        $labelFields = $source['label_fields'] ?? [];
        $orderBy = $source['order_by'] ?? $labelFields[0] ?? $valueField;
        $labelSqlParts = [];

        foreach ($labelFields as $labelField) {
            $labelSqlParts[] = 'COALESCE(`' . $labelField . '`, \'\')';
        }

        if (empty($labelSqlParts)) {
            $labelSqlParts[] = 'COALESCE(`' . $valueField . '`, \'\')';
        }

        $labelSql = "TRIM(CONCAT_WS(' ', " . implode(', ', $labelSqlParts) . ")) AS option_label";
        $query = 'SELECT `' . $valueField . '` AS option_value, ' . $labelSql . ' FROM `' . $table . '` ORDER BY `' . $orderBy . '` ASC';
        $result = mysqli_query($conn, $query);
        $options = [];

        if ($result) {
            while ($row = mysqli_fetch_assoc($result)) {
                $options[$row['option_value']] = trim($row['option_label']) !== '' ? trim($row['option_label']) : $row['option_value'];
            }
        }

        return $options;
    }

    return [];
}

function gc_fetch_record($table, $primaryKey, $id)
{
    $conn = gc_db();
    $id = (int) $id;
    $result = mysqli_query($conn, 'SELECT * FROM `' . $table . '` WHERE `' . $primaryKey . '` = ' . $id . ' LIMIT 1');

    if ($result && mysqli_num_rows($result) > 0) {
        return mysqli_fetch_assoc($result);
    }

    return null;
}

function gc_run_query($sql)
{
    $conn = gc_db();
    return mysqli_query($conn, $sql);
}

function gc_save_record($module, $mode, $id = null)
{
    $conn = gc_db();
    $fields = $module['fields'];
    $data = [];
    $errors = [];

    foreach ($fields as $name => $field) {
        $value = gc_clean($_POST[$name] ?? '');

        if (($field['required'] ?? true) && $value === '') {
            $errors[] = 'Le champ ' . $field['label'] . ' est obligatoire.';
        }

        $data[$name] = $value;
    }

    if (!empty($errors)) {
        return ['success' => false, 'errors' => $errors, 'data' => $data];
    }

    $columns = array_keys($data);
    $escapedValues = [];

    foreach ($data as $value) {
        $escapedValues[] = "'" . mysqli_real_escape_string($conn, $value) . "'";
    }

    if ($mode === 'edit') {
        $assignments = [];
        foreach ($columns as $column) {
            $assignments[] = '`' . $column . '` = ' . $escapedValues[array_search($column, $columns, true)];
        }

        $sql = 'UPDATE `' . $module['table'] . '` SET ' . implode(', ', $assignments) . ' WHERE `' . $module['primary_key'] . '` = ' . (int) $id;
    } else {
        $sql = 'INSERT INTO `' . $module['table'] . '` (`' . implode('`, `', $columns) . '`) VALUES (' . implode(', ', $escapedValues) . ')';
    }

    $success = mysqli_query($conn, $sql);

    if (!$success) {
        return ['success' => false, 'errors' => ['Erreur SQL: ' . mysqli_error($conn)], 'data' => $data];
    }

    return ['success' => true, 'errors' => [], 'data' => $data];
}

function gc_delete_record($module, $id)
{
    $conn = gc_db();
    $sql = 'DELETE FROM `' . $module['table'] . '` WHERE `' . $module['primary_key'] . '` = ' . (int) $id;
    return mysqli_query($conn, $sql);
}

function gc_render_options($field, $selected = '')
{
    $options = gc_module_options($field);
    $html = '';
    $html .= '<option value="">-- Selectionner --</option>';

    foreach ($options as $value => $label) {
        $isSelected = (string) $value === (string) $selected ? ' selected' : '';
        $html .= '<option value="' . gc_escape($value) . '"' . $isSelected . '>' . gc_escape($label) . '</option>';
    }

    return $html;
}

function gc_render_input($name, $field, $value)
{
    $type = $field['type'];
    $label = $field['label'];
    $required = !empty($field['required']) ? ' required' : '';
    $value = (string) $value;

    echo '<div class="form-group">';
    echo '<label for="' . gc_escape($name) . '">' . gc_escape($label) . '</label>';

    if ($type === 'select') {
        echo '<select id="' . gc_escape($name) . '" name="' . gc_escape($name) . '"' . $required . '>';
        echo gc_render_options($field, $value);
        echo '</select>';
    } elseif ($type === 'number') {
        echo '<input type="number" step="0.01" min="0" id="' . gc_escape($name) . '" name="' . gc_escape($name) . '" value="' . gc_escape($value) . '"' . $required . '>';
    } elseif ($type === 'date') {
        echo '<input type="date" id="' . gc_escape($name) . '" name="' . gc_escape($name) . '" value="' . gc_escape($value) . '"' . $required . '>';
    } else {
        echo '<input type="text" id="' . gc_escape($name) . '" name="' . gc_escape($name) . '" value="' . gc_escape($value) . '"' . $required . '>';
    }

    echo '</div>';
}

function gc_render_form_page($module, $mode, $basePath, $id = null)
{
    $record = [];
    $errors = [];

    if ($mode === 'edit' || $mode === 'delete') {
        $record = gc_fetch_record($module['table'], $module['primary_key'], $id);

        if (!$record) {
            gc_flash_set('error', 'Enregistrement introuvable.');
            gc_redirect(gc_nav_url($basePath, $module['folder'] . '/liste.php'));
        }
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $result = gc_save_record($module, $mode, $id);

        if ($result['success']) {
            gc_flash_set('success', $module['title'] . ' enregistre avec succes.');
            gc_redirect(gc_nav_url($basePath, $module['folder'] . '/liste.php'));
        }

        $errors = $result['errors'];
        $record = array_merge($record, $result['data']);
    }

    $pageTitle = $mode === 'edit' ? 'Modifier ' . $module['title'] : 'Ajouter ' . $module['title'];
    gc_render_header($pageTitle, $module['key'], $basePath);

    echo '<section class="content-card form-card">';
    echo '<div class="section-head">';
    echo '<h2>' . gc_escape($pageTitle) . '</h2>';
    echo '<a class="btn btn-secondary" href="' . gc_escape(gc_nav_url($basePath, $module['folder'] . '/liste.php')) . '">Retour a la liste</a>';
    echo '</div>';

    if (!empty($errors)) {
        echo '<div class="flash flash-error">';
        echo '<ul class="error-list">';
        foreach ($errors as $error) {
            echo '<li>' . gc_escape($error) . '</li>';
        }
        echo '</ul>';
        echo '</div>';
    }

    echo '<form method="post" class="form-grid">';
    foreach ($module['fields'] as $name => $field) {
        gc_render_input($name, $field, $record[$name] ?? '');
    }
    echo '<div class="form-actions">';
    echo '<button type="submit" class="btn btn-primary">' . ($mode === 'edit' ? 'Mettre a jour' : 'Enregistrer') . '</button>';
    echo '</div>';
    echo '</form>';
    echo '</section>';

    gc_render_footer();
}

function gc_render_delete_page($module, $basePath, $id = null)
{
    $record = gc_fetch_record($module['table'], $module['primary_key'], $id);

    if (!$record) {
        gc_flash_set('error', 'Enregistrement introuvable.');
        gc_redirect(gc_nav_url($basePath, $module['folder'] . '/liste.php'));
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (gc_delete_record($module, $id)) {
            gc_flash_set('success', $module['title'] . ' supprime avec succes.');
        } else {
            gc_flash_set('error', 'Suppression impossible.');
        }

        gc_redirect(gc_nav_url($basePath, $module['folder'] . '/liste.php'));
    }

    gc_render_header('Supprimer ' . $module['title'], $module['key'], $basePath);

    echo '<section class="content-card form-card">';
    echo '<div class="section-head">';
    echo '<h2>Confirmation de suppression</h2>';
    echo '<a class="btn btn-secondary" href="' . gc_escape(gc_nav_url($basePath, $module['folder'] . '/liste.php')) . '">Retour a la liste</a>';
    echo '</div>';
    echo '<p class="delete-warning">Vous etes sur le point de supprimer cet enregistrement. Cette action est definitive.</p>';
    echo '<div class="record-preview">';

    foreach ($record as $key => $value) {
        echo '<div><strong>' . gc_escape($key) . ':</strong> ' . gc_escape($value) . '</div>';
    }

    echo '</div>';
    echo '<form method="post" class="form-actions delete-actions">';
    echo '<button type="submit" class="btn btn-danger">Confirmer la suppression</button>';
    echo '</form>';
    echo '</section>';

    gc_render_footer();
}

function gc_render_list_page($module, $basePath)
{
    $query = $module['list_query'] ?? ('SELECT * FROM `' . $module['table'] . '` ORDER BY `' . $module['primary_key'] . '` DESC');
    $result = gc_run_query($query);
    $rows = [];

    if ($result) {
        while ($row = mysqli_fetch_assoc($result)) {
            $rows[] = $row;
        }
    }

    gc_render_header($module['title'], $module['key'], $basePath);

    echo '<section class="content-card">';
    echo '<div class="section-head">';
    echo '<h2>' . gc_escape($module['title']) . '</h2>';
    echo '<a class="btn btn-primary" href="' . gc_escape(gc_nav_url($basePath, $module['folder'] . '/ajouter.php')) . '">Nouvel enregistrement</a>';
    echo '</div>';

    if (empty($rows)) {
        echo '<div class="empty-state">Aucune donnee pour le moment.</div>';
    } else {
        echo '<div class="table-wrap">';
        echo '<table class="styled-table">';
        echo '<thead><tr>';
        foreach ($module['list_columns'] as $column) {
            echo '<th>' . gc_escape($column['label']) . '</th>';
        }
        echo '<th>Actions</th>';
        echo '</tr></thead>';
        echo '<tbody>';

        foreach ($rows as $row) {
            echo '<tr>';
            foreach ($module['list_columns'] as $column) {
                $value = $row[$column['field']] ?? '';
                echo '<td>' . gc_escape($value) . '</td>';
            }
            echo '<td class="action-cell">';
            if (!empty($module['allow_edit'])) {
                echo '<a class="btn btn-small" href="' . gc_escape(gc_nav_url($basePath, $module['folder'] . '/modifier.php?id=' . $row[$module['primary_key']])) . '">Modifier</a>';
            }
            if (!empty($module['allow_delete'])) {
                echo '<a class="btn btn-small btn-danger" href="' . gc_escape(gc_nav_url($basePath, $module['folder'] . '/supprimer.php?id=' . $row[$module['primary_key']])) . '">Supprimer</a>';
            }
            echo '</td>';
            echo '</tr>';
        }

        echo '</tbody>';
        echo '</table>';
        echo '</div>';
    }

    echo '</section>';
    gc_render_footer();
}
