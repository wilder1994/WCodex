<?php

declare(strict_types=1);

function landing_carousel_ensure_schema(): void
{
    static $ready = false;
    if ($ready) {
        return;
    }

    db()->exec(
        'CREATE TABLE IF NOT EXISTS landing_carousel_slides (
            id int unsigned NOT NULL AUTO_INCREMENT,
            sort_order int NOT NULL DEFAULT 0,
            is_active tinyint(1) NOT NULL DEFAULT 1,
            media_type varchar(16) NOT NULL DEFAULT \'video\',
            media_url varchar(500) NOT NULL,
            poster_url varchar(500) DEFAULT NULL,
            kicker varchar(120) DEFAULT NULL,
            title varchar(180) NOT NULL,
            body text,
            created_at datetime NOT NULL,
            updated_at datetime NOT NULL,
            PRIMARY KEY (id),
            KEY landing_carousel_slides_order (is_active, sort_order, id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
    );
    landing_carousel_seed_if_empty();
    $ready = true;
}

/**
 * @return list<array{sort_order: int, is_active: int, media_type: string, media_url: string, poster_url: string, kicker: string, title: string, body: string}>
 */
function landing_carousel_defaults(): array
{
    return [
        [
            'sort_order' => 1,
            'is_active' => 1,
            'media_type' => 'video',
            'media_url' => '/media/wcodex-hero.mp4',
            'poster_url' => '/media/wcodex-hero-software.jpg',
            'kicker' => 'Desarrollo de software',
            'title' => 'Software para operar la empresa.',
            'body' => 'WCodex diseña productos que una empresa usa todos los días: supervisión, taller y la marca de cada cliente.',
        ],
        [
            'sort_order' => 2,
            'is_active' => 1,
            'media_type' => 'image',
            'media_url' => '/media/wcodex-hero-supervision.jpg',
            'poster_url' => '',
            'kicker' => 'Zentra',
            'title' => 'Supervisión, accesos y observatorio.',
            'body' => 'La operación de la empresa de seguridad, con sus clientes y su gente, en un solo producto.',
        ],
        [
            'sort_order' => 3,
            'is_active' => 1,
            'media_type' => 'image',
            'media_url' => '/media/wcodex-hero-armory.jpg',
            'poster_url' => '',
            'kicker' => 'Manejo de armamento',
            'title' => 'El taller, con orden.',
            'body' => 'Órdenes, clientes y licencia del taller de armería, listos para quien opera el banco de trabajo.',
        ],
    ];
}

function landing_carousel_seed_if_empty(): void
{
    $count = (int) db()->query('SELECT COUNT(*) FROM landing_carousel_slides')->fetchColumn();
    if ($count > 0) {
        return;
    }

    $insert = db()->prepare(
        'INSERT INTO landing_carousel_slides (sort_order, is_active, media_type, media_url, poster_url, kicker, title, body, created_at, updated_at)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())'
    );
    foreach (landing_carousel_defaults() as $slide) {
        $insert->execute([
            $slide['sort_order'],
            $slide['is_active'],
            $slide['media_type'],
            $slide['media_url'],
            $slide['poster_url'] !== '' ? $slide['poster_url'] : null,
            $slide['kicker'],
            $slide['title'],
            $slide['body'],
        ]);
    }
}

function landing_carousel_safe_url(string $url): string
{
    $url = trim($url);
    if ($url === '') {
        return '';
    }
    if (preg_match('#^/media/[A-Za-z0-9._/-]+$#', $url) === 1 && ! str_contains($url, '..')) {
        return $url;
    }
    if (preg_match('#^https?://#i', $url) !== 1) {
        return '';
    }
    $parts = parse_url($url);
    if (! is_array($parts) || empty($parts['host']) || isset($parts['user']) || isset($parts['pass'])) {
        return '';
    }

    return $url;
}

function landing_carousel_detect_type(string $url, string $fallback = 'image'): string
{
    $path = strtolower((string) (parse_url($url, PHP_URL_PATH) ?: $url));
    if (preg_match('/\.(mp4|webm|ogv|ogg)$/', $path) === 1) {
        return 'video';
    }
    if (preg_match('/\.(jpe?g|png|webp|gif)$/', $path) === 1) {
        return 'image';
    }

    return in_array($fallback, ['video', 'image'], true) ? $fallback : 'image';
}

function landing_carousel_upload_dir(): string
{
    $roots = [
        dirname(__DIR__).'/htdocs/wcodex.cloud/media',
        dirname(__DIR__).'/htdocs/media',
    ];
    $mediaRoot = $roots[1];
    foreach ($roots as $root) {
        if (is_dir($root)) {
            $mediaRoot = $root;
            break;
        }
    }

    $dir = $mediaRoot.'/carousel';
    if (! is_dir($dir)) {
        mkdir($dir, 0775, true);
    }

    return $dir;
}

/**
 * @return array{ok: bool, url?: string, type?: string, error?: string}
 */
function landing_carousel_store_upload(string $field): array
{
    if (empty($_FILES[$field]['tmp_name']) || ! is_uploaded_file((string) $_FILES[$field]['tmp_name'])) {
        return ['ok' => false];
    }

    $tmp = (string) $_FILES[$field]['tmp_name'];
    $size = (int) ($_FILES[$field]['size'] ?? 0);
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = (string) $finfo->file($tmp);
    $map = [
        'video/mp4' => ['ext' => 'mp4', 'type' => 'video', 'max' => 41_943_040],
        'video/webm' => ['ext' => 'webm', 'type' => 'video', 'max' => 41_943_040],
        'image/jpeg' => ['ext' => 'jpg', 'type' => 'image', 'max' => 4_194_304],
        'image/png' => ['ext' => 'png', 'type' => 'image', 'max' => 4_194_304],
        'image/webp' => ['ext' => 'webp', 'type' => 'image', 'max' => 4_194_304],
    ];
    if (! isset($map[$mime])) {
        return ['ok' => false, 'error' => 'El archivo debe ser MP4, WebM, JPG, PNG o WebP.'];
    }
    $rule = $map[$mime];
    if ($size < 1 || $size > $rule['max']) {
        return ['ok' => false, 'error' => $rule['type'] === 'video' ? 'El video debe pesar máximo 40 MB.' : 'La imagen debe pesar máximo 4 MB.'];
    }

    $name = 'slide-'.bin2hex(random_bytes(8)).'.'.$rule['ext'];
    $dest = landing_carousel_upload_dir().'/'.$name;
    if (! move_uploaded_file($tmp, $dest)) {
        return ['ok' => false, 'error' => 'No se pudo guardar el archivo.'];
    }

    return ['ok' => true, 'url' => '/media/carousel/'.$name, 'type' => $rule['type']];
}

/**
 * @return list<array<string, mixed>>
 */
function landing_carousel_all_slides(): array
{
    landing_carousel_ensure_schema();

    return db()->query(
        'SELECT id, sort_order, is_active, media_type, media_url, poster_url, kicker, title, body
         FROM landing_carousel_slides
         ORDER BY sort_order ASC, id ASC'
    )->fetchAll();
}

/**
 * @return list<array<string, mixed>>
 */
function landing_carousel_public_slides(): array
{
    try {
        landing_carousel_ensure_schema();
        $rows = db()->query(
            'SELECT id, sort_order, is_active, media_type, media_url, poster_url, kicker, title, body
             FROM landing_carousel_slides
             WHERE is_active = 1
             ORDER BY sort_order ASC, id ASC'
        )->fetchAll();
        if ($rows !== []) {
            return $rows;
        }
    } catch (Throwable) {
        // La bienvenida pública sigue visible si la base no responde.
    }

    return landing_carousel_defaults();
}

function landing_carousel_media_html(array $slide): string
{
    $url = landing_carousel_safe_url((string) ($slide['media_url'] ?? ''));
    $type = landing_carousel_detect_type($url, (string) ($slide['media_type'] ?? 'image'));
    if ($url === '') {
        return '';
    }
    if ($type === 'video') {
        $poster = landing_carousel_safe_url((string) ($slide['poster_url'] ?? ''));
        $posterAttr = $poster !== '' ? ' poster="'.e($poster).'"' : '';
        $mime = str_ends_with(strtolower($url), '.webm') ? 'video/webm' : 'video/mp4';

        return '<video autoplay muted loop playsinline'.$posterAttr.'><source src="'.e($url).'" type="'.$mime.'"></video>';
    }

    return '<img src="'.e($url).'" alt="">';
}

function landing_carousel_slide_html(array $slide, bool $first): string
{
    $media = landing_carousel_media_html($slide);
    if ($media === '') {
        return '';
    }

    return '<article class="slide'.($first ? ' on' : '').'">'.$media
        .'<div class="veil"></div><div class="copy"><p class="kicker">'.e((string) ($slide['kicker'] ?? '')).'</p>'
        .'<h1>'.e((string) ($slide['title'] ?? '')).'</h1>'
        .'<p>'.e((string) ($slide['body'] ?? '')).'</p></div></article>';
}

/**
 * @return array{sort_order: int, is_active: int, media_type: string, media_url: string, poster_url: ?string, kicker: string, title: string, body: string}|string
 */
function landing_carousel_payload_from_post(): array|string
{
    $title = trim((string) ($_POST['title'] ?? ''));
    if ($title === '') {
        return 'El título es obligatorio.';
    }

    $upload = landing_carousel_store_upload('media_file');
    if (isset($upload['error'])) {
        return (string) $upload['error'];
    }

    $mediaUrl = landing_carousel_safe_url((string) ($_POST['media_url'] ?? ''));
    $mediaType = landing_carousel_detect_type($mediaUrl, (string) ($_POST['media_type'] ?? 'video'));
    if (! empty($upload['ok'])) {
        $mediaUrl = (string) $upload['url'];
        $mediaType = (string) $upload['type'];
    }
    if ($mediaUrl === '') {
        return 'Indique una URL de /media o https, o suba un archivo.';
    }

    $posterUrl = landing_carousel_safe_url((string) ($_POST['poster_url'] ?? ''));

    return [
        'sort_order' => (int) ($_POST['sort_order'] ?? 0),
        'is_active' => isset($_POST['is_active']) ? 1 : 0,
        'media_type' => $mediaType,
        'media_url' => $mediaUrl,
        'poster_url' => $posterUrl !== '' ? $posterUrl : null,
        'kicker' => trim((string) ($_POST['kicker'] ?? '')),
        'title' => $title,
        'body' => trim((string) ($_POST['body'] ?? '')),
    ];
}

function landing_carousel_handle_post(): string
{
    csrf_check();
    landing_carousel_ensure_schema();
    $form = (string) ($_POST['form'] ?? '');

    if ($form === 'slide_delete') {
        $id = (int) ($_POST['id'] ?? 0);
        if ($id > 0) {
            db()->prepare('DELETE FROM landing_carousel_slides WHERE id = ?')->execute([$id]);
        }

        return 'Diapositiva quitada del carrusel.';
    }

    $payload = landing_carousel_payload_from_post();
    if (is_string($payload)) {
        return $payload;
    }

    if ($form === 'slide_create') {
        db()->prepare(
            'INSERT INTO landing_carousel_slides (sort_order, is_active, media_type, media_url, poster_url, kicker, title, body, created_at, updated_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())'
        )->execute([
            $payload['sort_order'],
            $payload['is_active'],
            $payload['media_type'],
            $payload['media_url'],
            $payload['poster_url'],
            $payload['kicker'],
            $payload['title'],
            $payload['body'],
        ]);

        return 'Diapositiva agregada al carrusel.';
    }

    if ($form === 'slide_update') {
        $id = (int) ($_POST['id'] ?? 0);
        if ($id < 1) {
            return 'No se encontró la diapositiva.';
        }
        db()->prepare(
            'UPDATE landing_carousel_slides
             SET sort_order = ?, is_active = ?, media_type = ?, media_url = ?, poster_url = ?, kicker = ?, title = ?, body = ?, updated_at = NOW()
             WHERE id = ?'
        )->execute([
            $payload['sort_order'],
            $payload['is_active'],
            $payload['media_type'],
            $payload['media_url'],
            $payload['poster_url'],
            $payload['kicker'],
            $payload['title'],
            $payload['body'],
            $id,
        ]);

        return 'Carrusel actualizado.';
    }

    return 'No se reconoció la acción.';
}

function landing_carousel_ajustes_url(string $tab = 'general', array $query = []): string
{
    $url = '/index.php?p=ajustes';
    if ($tab !== '' && $tab !== 'general') {
        $url .= '&tab='.rawurlencode($tab);
    }
    foreach ($query as $key => $value) {
        $url .= '&'.rawurlencode((string) $key).'='.rawurlencode((string) $value);
    }

    return $url;
}

function landing_carousel_current_tab(): string
{
    $tab = (string) ($_GET['tab'] ?? '');
    $path = (string) ($_GET['path'] ?? '');
    if ($tab === 'carrusel') {
        return 'carrusel';
    }
    if ($tab === 'documentos' || str_contains($path, '/admin/settings/document-types')) {
        return 'documentos';
    }

    return 'general';
}

function landing_carousel_slide_form(array $slide, bool $create = false): string
{
    $id = (int) ($slide['id'] ?? 0);
    $prefix = $create ? 'new_' : 'slide_'.$id.'_';
    $active = (int) ($slide['is_active'] ?? 1) === 1;
    $type = (string) ($slide['media_type'] ?? 'video');
    $html = '<form class="carousel-slide-form" method="post" enctype="multipart/form-data" action="'.e(landing_carousel_ajustes_url('carrusel')).'">'
        .'<input type="hidden" name="csrf" value="'.e(csrf_token()).'">'
        .'<input type="hidden" name="form" value="'.($create ? 'slide_create' : 'slide_update').'">';
    if (! $create) {
        $html .= '<input type="hidden" name="id" value="'.$id.'">';
    }
    $html .= '<div class="form-grid cols-2">'
        .'<div class="field"><label for="'.$prefix.'title">Título</label><input id="'.$prefix.'title" name="title" type="text" required value="'.e((string) ($slide['title'] ?? '')).'"></div>'
        .'<div class="field"><label for="'.$prefix.'media_url">URL</label><input id="'.$prefix.'media_url" name="media_url" type="text" value="'.e((string) ($slide['media_url'] ?? '')).'" placeholder="/media/archivo.mp4 o https://"></div>'
        .'<div class="field"><label for="'.$prefix.'sort_order">Orden</label><input id="'.$prefix.'sort_order" name="sort_order" type="number" value="'.e((string) ((int) ($slide['sort_order'] ?? 0))).'"></div>'
        .'<div class="field"><label for="'.$prefix.'media_type">Tipo de medio</label><select id="'.$prefix.'media_type" name="media_type"><option value="video"'.($type === 'video' ? ' selected' : '').'>Video</option><option value="image"'.($type === 'image' ? ' selected' : '').'>Imagen</option></select></div>'
        .'<div class="field field-check"><label><input type="checkbox" name="is_active" value="1"'.($active ? ' checked' : '').'> Activo</label></div>'
        .'<div class="field"><label for="'.$prefix.'kicker">Etiqueta</label><input id="'.$prefix.'kicker" name="kicker" type="text" value="'.e((string) ($slide['kicker'] ?? '')).'"></div>'
        .'<div class="field carousel-span"><label for="'.$prefix.'body">Texto</label><textarea id="'.$prefix.'body" name="body" rows="2">'.e((string) ($slide['body'] ?? '')).'</textarea></div>'
        .'<div class="field"><label for="'.$prefix.'poster_url">URL de portada</label><input id="'.$prefix.'poster_url" name="poster_url" type="text" value="'.e((string) ($slide['poster_url'] ?? '')).'" placeholder="/media/portada.jpg"></div>'
        .landing_carousel_dropzone_html($prefix)
        .'<p class="carousel-media-help">Videos: use relación 16:9. Medida ideal 1920 × 1080 px (también sirve 1280 × 720 px). El carrusel ocupa el ancho completo y la mitad del alto de la pantalla (mínimo 300 px). En escritorio el marco es más ancho que 16:9, así que los lados del video se ven completos; si hay recorte, es arriba y abajo. Deje el contenido importante al centro. En pantallas estrechas el marco es más alto y puede recortar los lados: deje margen a izquierda y derecha.</p>'
        .'<p class="form-actions"><button type="submit">'.($create ? 'Crear diapositiva' : 'Guardar cambios').'</button> <button type="button" class="carousel-modal-cancel" data-carousel-close>Cancelar</button></p>'
        .'</div></form>';

    return $html;
}

function landing_carousel_dropzone_html(string $prefix): string
{
    $id = $prefix.'media_file';

    return '<div class="field carousel-span">'
        .'<label for="'.$id.'">Subir archivo</label>'
        .'<input id="'.$id.'" class="carousel-file-input" name="media_file" type="file" accept="video/mp4,video/webm,image/jpeg,image/png,image/webp">'
        .'<label class="carousel-dropzone" data-carousel-dropzone for="'.$id.'" tabindex="0" aria-label="Seleccione o arrastre un video o una imagen">'
        .'<p data-carousel-drop-empty>Seleccione o arrastre un video o una imagen</p>'
        .'<span>MP4, WebM, JPG, PNG o WebP · video máximo 40 MB · imagen máximo 4 MB</span>'
        .'<p data-carousel-drop-name hidden></p>'
        .'</label></div>';
}

function landing_carousel_preview_html(array $slide): string
{
    $url = landing_carousel_safe_url((string) ($slide['media_url'] ?? ''));
    $type = landing_carousel_detect_type($url, (string) ($slide['media_type'] ?? 'image'));
    if ($url === '') {
        return '<div class="carousel-card-preview is-empty"></div>';
    }
    if ($type === 'video') {
        $poster = landing_carousel_safe_url((string) ($slide['poster_url'] ?? ''));
        $posterAttr = $poster !== '' ? ' poster="'.e($poster).'"' : '';

        return '<div class="carousel-card-preview"><video muted playsinline preload="metadata"'.$posterAttr.' src="'.e($url).'"></video></div>';
    }

    return '<div class="carousel-card-preview"><img src="'.e($url).'" alt=""></div>';
}

function landing_carousel_modal_html(string $id, string $title, string $form): string
{
    return '<div class="carousel-modal" id="'.e($id).'" hidden>'
        .'<div class="carousel-modal-backdrop" data-carousel-close></div>'
        .'<div class="carousel-modal-card" role="dialog" aria-modal="true" aria-labelledby="'.e($id).'-title">'
        .'<div class="carousel-modal-head"><h3 id="'.e($id).'-title">'.e($title).'</h3>'
        .'<button type="button" class="carousel-modal-cancel" data-carousel-close aria-label="Cerrar">Cerrar</button></div>'
        .$form
        .'</div></div>';
}

function landing_carousel_cards_html(): string
{
    $notice = '';
    if (! empty($_SESSION['ajustes_notice'])) {
        $notice = (string) $_SESSION['ajustes_notice'];
        unset($_SESSION['ajustes_notice']);
    }

    $slides = landing_carousel_all_slides();
    $ok = $notice !== '' && ! str_contains(mb_strtolower($notice), 'debe') && ! str_contains(mb_strtolower($notice), 'indique') && ! str_contains(mb_strtolower($notice), 'obligatorio') && ! str_contains(mb_strtolower($notice), 'no se');
    $html = '<section class="carousel-board" id="carrusel-bienvenida">';
    if ($notice !== '') {
        $html .= '<p class="'.($ok ? 'ok' : 'err').'">'.e($notice).'</p>';
    }
    $html .= '<div class="carousel-card-grid">';
    foreach ($slides as $slide) {
        $id = (int) $slide['id'];
        $state = ((int) ($slide['is_active'] ?? 0) === 1) ? 'Activo' : 'Inactivo';
        $html .= '<article class="carousel-card">'
            .landing_carousel_preview_html($slide)
            .'<div class="carousel-card-meta"><strong>'.e((string) $slide['title']).'</strong><span>Orden '.(int) $slide['sort_order'].' · '.$state.'</span></div>'
            .'<div class="carousel-card-actions">'
            .'<button type="button" data-carousel-open="carousel-modal-'.$id.'">Editar</button>'
            .'<form method="post" action="'.e(landing_carousel_ajustes_url('carrusel')).'" onsubmit="return confirm(\'¿Quitar esta diapositiva del carrusel?\')">'
            .'<input type="hidden" name="csrf" value="'.e(csrf_token()).'">'
            .'<input type="hidden" name="form" value="slide_delete">'
            .'<input type="hidden" name="id" value="'.$id.'">'
            .'<button type="submit" class="carousel-card-remove">Quitar</button></form>'
            .'</div></article>';
    }
    if ($slides === []) {
        $html .= '<p class="carousel-empty">No hay diapositivas en el carrusel.</p>';
    }
    $html .= '</div>';
    foreach ($slides as $slide) {
        $id = (int) $slide['id'];
        $html .= landing_carousel_modal_html('carousel-modal-'.$id, 'Editar diapositiva', landing_carousel_slide_form($slide));
    }
    $html .= landing_carousel_modal_html(
        'carousel-modal-create',
        'Crear diapositiva',
        landing_carousel_slide_form([
            'title' => '',
            'kicker' => '',
            'body' => '',
            'media_url' => '',
            'poster_url' => '',
            'sort_order' => count($slides) + 1,
            'is_active' => 1,
            'media_type' => 'video',
        ], true)
    );
    $openCreate = ((string) ($_GET['crear'] ?? '')) === '1' ? 'true' : 'false';
    $html .= '<script>(function(){function openModal(id){var el=document.getElementById(id);if(el)el.hidden=false;}function closeModal(el){if(el)el.hidden=true;}document.querySelectorAll("[data-carousel-open]").forEach(function(btn){btn.addEventListener("click",function(){openModal(btn.getAttribute("data-carousel-open"));});});document.querySelectorAll("[data-carousel-close]").forEach(function(btn){btn.addEventListener("click",function(){closeModal(btn.closest(".carousel-modal"));});});document.addEventListener("keydown",function(ev){if(ev.key==="Escape"){document.querySelectorAll(".carousel-modal").forEach(closeModal);}});var create=document.querySelector("[data-carousel-create]");if(create){create.addEventListener("click",function(ev){if(create.getAttribute("data-carousel-here")==="1"){ev.preventDefault();openModal("carousel-modal-create");}});}document.querySelectorAll("[data-carousel-dropzone]").forEach(function(zone){var field=zone.closest(".field");var input=field?field.querySelector("input[type=file]"):null;if(!input)return;var empty=zone.querySelector("[data-carousel-drop-empty]");var nameEl=zone.querySelector("[data-carousel-drop-name]");function showFile(file){if(!file||!empty||!nameEl)return;empty.hidden=true;nameEl.hidden=false;nameEl.textContent=file.name;}function assignFile(file){if(!file)return;var transfer=new DataTransfer();transfer.items.add(file);input.files=transfer.files;showFile(file);}zone.addEventListener("keydown",function(ev){if(ev.key==="Enter"||ev.key===" "){ev.preventDefault();input.click();}});input.addEventListener("change",function(){if(input.files&&input.files[0])showFile(input.files[0]);});["dragenter","dragover"].forEach(function(type){zone.addEventListener(type,function(ev){ev.preventDefault();ev.stopPropagation();zone.classList.add("is-drag");});});["dragleave","drop"].forEach(function(type){zone.addEventListener(type,function(ev){ev.preventDefault();ev.stopPropagation();zone.classList.remove("is-drag");});});zone.addEventListener("drop",function(ev){var file=ev.dataTransfer&&ev.dataTransfer.files?ev.dataTransfer.files[0]:null;assignFile(file);});});if('.$openCreate.'){openModal("carousel-modal-create");}})();</script>';

    return $html.'</section>';
}

function landing_carousel_ajustes_chrome_html(): string
{
    $tab = landing_carousel_current_tab();
    $tabs = [
        'general' => ['label' => 'General', 'href' => landing_carousel_ajustes_url('general')],
        'documentos' => ['label' => 'Tipos de documentos', 'href' => landing_carousel_ajustes_url('documentos')],
        'carrusel' => ['label' => 'Carrusel', 'href' => landing_carousel_ajustes_url('carrusel')],
    ];
    $html = '<nav class="ajustes-tabs" aria-label="Secciones de Ajustes">';
    foreach ($tabs as $key => $item) {
        $html .= '<a href="'.e($item['href']).'" class="ajustes-tab'.($tab === $key ? ' on' : '').'">'.e($item['label']).'</a>';
    }
    $html .= '</nav>';
    $createHref = landing_carousel_ajustes_url('carrusel', ['crear' => '1']);
    $html .= '<p class="ajustes-actions"><a class="ajustes-back" href="/index.php?p=dashboard">Volver</a>'
        .'<a class="ajustes-create" href="'.e($createHref).'" data-carousel-create'.($tab === 'carrusel' ? ' data-carousel-here="1"' : '').'>Crear</a></p>';

    return $html;
}

function wcodex_ajustes_rewrite(string $html): string
{
    $chrome = landing_carousel_ajustes_chrome_html();
    $replaced = preg_replace(
        '/<div class="flex flex-wrap gap-2 mb-4">.*?<\/div>/s',
        $chrome,
        $html,
        1
    );
    $html = is_string($replaced) ? $replaced : $html;
    if (! str_contains($html, 'class="ajustes-tabs"')) {
        $html = wcodex_inject_before_main_end($html, $chrome);
    }
    if (landing_carousel_current_tab() !== 'carrusel') {
        return $html;
    }

    $cards = landing_carousel_cards_html();
    $swapped = preg_replace(
        '/(<p class="ajustes-actions">.*?<\/p>).*(<\/main>)/s',
        '$1'.$cards.'$2',
        $html,
        1
    );

    return is_string($swapped) ? $swapped : $html.$cards;
}

function page_ajustes(array $user): void
{
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $_SESSION['ajustes_notice'] = landing_carousel_handle_post();
        redirect_url(landing_carousel_ajustes_url('carrusel'));
    }

    $tab = landing_carousel_current_tab();
    if ($tab === 'documentos') {
        $_GET['path'] = '/admin/settings/document-types';
        page_platform($user, '/admin/settings/document-types');
    }

    $_GET['path'] = '/admin/settings';
    page_platform($user, '/admin/settings');
}
