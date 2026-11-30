<?php

declare(strict_types=1);

const LANDING_MAX_ITEMS = 20;
const LANDING_MAX_BYTES = 50 * 1024 * 1024;
const LANDING_DIR = APP_ROOT . '/uploads/landing';
const LANDING_TYPES = [
    'image/jpeg' => ['image', 'jpg'],
    'image/png'  => ['image', 'png'],
    'image/webp' => ['image', 'webp'],
    'video/mp4'  => ['video', 'mp4'],
    'video/webm' => ['video', 'webm'],
];

function ini_bytes(string $value): int
{
    $value = trim($value);
    $number = (int) $value;

    return match (strtolower(substr($value, -1))) {
        'g' => $number * 1024 ** 3,
        'm' => $number * 1024 ** 2,
        'k' => $number * 1024,
        default => $number,
    };
}

function landing_items(): array
{
    $file = LANDING_DIR . '/manifest.json';
    if (!is_file($file)) {
        return [];
    }
    $data = json_decode((string) file_get_contents($file), true);

    return is_array($data) ? array_values($data) : [];
}

function landing_save(array $items): void
{
    if (!is_dir(LANDING_DIR)) {
        mkdir(LANDING_DIR, 0755, true);
    }
    file_put_contents(
        LANDING_DIR . '/manifest.json',
        json_encode(array_values($items), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES),
        LOCK_EX
    );
}

function landing_upload_error(int $code): string
{
    return match ($code) {
        UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'larger than the server upload limit of ' . ini_get('upload_max_filesize'),
        UPLOAD_ERR_PARTIAL => 'the upload was interrupted',
        UPLOAD_ERR_NO_FILE => 'no file was received',
        default => 'the server could not receive the file',
    };
}

function landing_store_one(int $error, string $tmp, int $size): array
{
    if ($error !== UPLOAD_ERR_OK) {
        return ['error' => landing_upload_error($error)];
    }
    if (!is_uploaded_file($tmp)) {
        return ['error' => 'not a valid upload'];
    }
    if ($size > LANDING_MAX_BYTES) {
        return ['error' => 'larger than 50 MB'];
    }

    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($tmp);
    $spec = LANDING_TYPES[$mime] ?? null;
    if ($spec === null) {
        return ['error' => 'unsupported type (' . $mime . ')'];
    }

    if (!is_dir(LANDING_DIR)) {
        mkdir(LANDING_DIR, 0755, true);
    }
    $stored = bin2hex(random_bytes(12)) . '.' . $spec[1];
    if (!move_uploaded_file($tmp, LANDING_DIR . '/' . $stored)) {
        return ['error' => 'the server could not save the file'];
    }

    return [
        'item' => [
            'id'      => bin2hex(random_bytes(6)),
            'file'    => $stored,
            'type'    => $spec[0],
            'mime'    => $mime,
            'active'  => true,
            'created' => date('Y-m-d H:i:s'),
        ],
    ];
}

function landing_public(): array
{
    $out = [];
    foreach (landing_items() as $item) {
        if (!empty($item['active'])) {
            $out[] = ['src' => 'uploads/landing/' . basename($item['file']), 'type' => $item['type']];
        }
    }

    return $out;
}

function landing_handle_post(): never
{
    if (empty($_POST) && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
        flash('The upload is larger than the server allows (post_max_size). Raise post_max_size in php.ini and restart Apache.');
        redirect('admin/?t=landing');
    }

    csrf_check();

    $action = (string) ($_POST['action'] ?? '');
    if (!in_array($action, ['landing_upload', 'landing_toggle', 'landing_delete'], true) || !can('product.manage')) {
        deny('landing ' . substr($action, 0, 30));
    }

    $items = landing_items();
    $message = 'Saved.';

    if ($action === 'landing_upload') {
        $files = $_FILES['media'] ?? null;
        $added = 0;
        $problems = [];

        if ($files && is_array($files['name'])) {
            foreach ($files['name'] as $i => $originalName) {
                $label = basename((string) $originalName) ?: 'file ' . ($i + 1);
                if (count($items) >= LANDING_MAX_ITEMS) {
                    $problems[] = $label . ' (limit of ' . LANDING_MAX_ITEMS . ' reached)';
                    continue;
                }
                $result = landing_store_one(
                    (int) $files['error'][$i],
                    (string) $files['tmp_name'][$i],
                    (int) $files['size'][$i]
                );
                if (isset($result['item'])) {
                    $items[] = $result['item'];
                    $added++;
                } else {
                    $problems[] = $label . ' (' . $result['error'] . ')';
                }
            }
        }

        landing_save($items);
        $message = $added . ' file(s) added.';
        if ($problems) {
            $message .= ' Not added: ' . implode('; ', array_slice($problems, 0, 5));
            if (count($problems) > 5) {
                $message .= ' and ' . (count($problems) - 5) . ' more.';
            }
        }
        audit('landing.upload', $added . ' added, ' . count($problems) . ' not added');
    } else {
        $id = (string) ($_POST['id'] ?? '');
        foreach ($items as $k => $item) {
            if (($item['id'] ?? '') !== $id) {
                continue;
            }
            if ($action === 'landing_toggle') {
                $items[$k]['active'] = empty($item['active']);
                audit('landing.toggle', $id);
            } else {
                @unlink(LANDING_DIR . '/' . basename($item['file']));
                unset($items[$k]);
                $items = array_values($items);
                audit('landing.delete', $id);
            }
            landing_save($items);
            break;
        }
    }

    flash($message);
    redirect('admin/?t=landing');
}