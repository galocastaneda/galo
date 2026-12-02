<?php
/**
 * Componentes reutilizables del sitio público.
 */
declare(strict_types=1);

/** Tarjeta de servicio. */
function componente_servicio(array $s, int $indice = 0): string
{
    $precio = formato_precio($s['precio'], (bool) $s['precio_desde']);
    $msg    = 'Hola Nör Detailing, quisiera consultar por el servicio: ' . $s['nombre'] . '.';
    $wa     = whatsapp_link($msg);
    ob_start(); ?>
    <article class="service-card reveal" style="--d: <?= $indice * 80 ?>ms" id="servicio-<?= e($s['slug']) ?>">
        <div class="service-card__media">
            <?php if (!empty($s['imagen'])): ?>
                <img src="<?= e(url($s['imagen'])) ?>" alt="<?= e($s['nombre']) ?> en Nör Detailing" loading="lazy" decoding="async" width="640" height="420">
            <?php else: ?>
                <div class="service-card__art" aria-hidden="true">
                    <span class="service-card__num"><?= str_pad((string) ($indice + 1), 2, '0', STR_PAD_LEFT) ?></span>
                    <?= icono($s['icono'] ?: 'spark', 'service-card__icon') ?>
                </div>
            <?php endif; ?>
        </div>
        <div class="service-card__body">
            <h3 class="service-card__title"><?= e($s['nombre']) ?></h3>
            <p class="service-card__text"><?= e($s['descripcion_corta']) ?></p>
            <div class="service-card__foot">
                <?php if ($precio !== ''): ?>
                    <span class="price<?= $precio === 'A consultar' ? ' price--muted' : '' ?>"><?= e($precio) ?></span>
                <?php endif; ?>
                <a class="link-arrow" href="<?= e(url('reservar.php?servicio=' . (int) $s['id'])) ?>">Consultar <?= icono('arrow') ?></a>
            </div>
        </div>
    </article>
    <?php
    return (string) ob_get_clean();
}

/** Tarjeta de paquete. */
function componente_paquete(array $p, int $indice = 0): string
{
    $precio = formato_precio($p['precio'], (bool) $p['precio_desde']);
    ob_start(); ?>
    <article class="package reveal<?= $p['destacado'] ? ' package--featured' : '' ?>" style="--d: <?= $indice * 90 ?>ms">
        <?php if ($p['destacado']): ?><span class="package__badge">Recomendado</span><?php endif; ?>
        <header class="package__head">
            <p class="package__label">Paquete</p>
            <h3 class="package__name"><?= e($p['nombre']) ?></h3>
            <?php if ($precio !== ''): ?>
                <p class="package__price<?= $precio === 'A consultar' ? ' package__price--muted' : '' ?>"><?= e($precio) ?></p>
            <?php endif; ?>
        </header>
        <?php if (!empty($p['descripcion'])): ?>
            <p class="package__desc"><?= e_nl($p['descripcion']) ?></p>
        <?php endif; ?>
        <?php if (!empty($p['items'])): ?>
            <ul class="package__list">
                <?php foreach ($p['items'] as $item): ?>
                    <li><?= icono('check') ?><span><?= e($item) ?></span></li>
                <?php endforeach; ?>
            </ul>
        <?php else: ?>
            <p class="package__empty">Consultanos qué incluye este paquete.</p>
        <?php endif; ?>
        <a class="btn <?= $p['destacado'] ? 'btn--primary' : 'btn--outline' ?> btn--block" href="<?= e(url('reservar.php?paquete=' . (int) $p['id'])) ?>">Reservar <?= e($p['nombre']) ?></a>
    </article>
    <?php
    return (string) ob_get_clean();
}

/** Grilla de trabajos (galería). */
function componente_galeria(array $trabajos, bool $filtros = false): string
{
    ob_start();
    if (!$trabajos): ?>
        <div class="gallery-empty reveal">
            <div class="gallery-empty__frame" aria-hidden="true">
                <span></span><span></span><span></span>
            </div>
            <h3>Muy pronto, nuestros trabajos</h3>
            <p>Estamos preparando la galería con fotos reales de vehículos tratados en Nör Detailing.
                <?php if (instagram_link()): ?>Mientras tanto, mirá los resultados en nuestro Instagram.<?php endif; ?></p>
            <?php if (instagram_link()): ?>
                <a class="btn btn--outline" href="<?= e(instagram_link()) ?>" target="_blank" rel="noopener"><?= icono('instagram') ?> @<?= e(instagram_usuario()) ?></a>
            <?php endif; ?>
        </div>
    <?php
        return (string) ob_get_clean();
    endif;

    $categorias = array_values(array_unique(array_map(fn($t) => $t['categoria'], $trabajos)));
    if ($filtros && count($categorias) > 1): ?>
        <div class="filters" role="toolbar" aria-label="Filtrar trabajos por categoría" data-filters>
            <button type="button" class="filter is-active" data-filter="*" aria-pressed="true">Todos</button>
            <?php foreach ($categorias as $cat): ?>
                <button type="button" class="filter" data-filter="<?= e(slugify($cat)) ?>" aria-pressed="false"><?= e($cat) ?></button>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
    <div class="gallery" data-gallery>
        <?php foreach ($trabajos as $i => $t):
            $comparar = $t['antes'] && $t['despues'];
            $fotosLightbox = array_map(fn($f) => [
                'src' => url($f['archivo']),
                'alt' => $f['texto_alt'] ?: $t['titulo'],
                'tipo' => $f['tipo'],
            ], $t['fotos']);
        ?>
            <figure class="work reveal<?= $t['destacado'] ? ' work--featured' : '' ?>" style="--d: <?= ($i % 6) * 70 ?>ms" data-category="<?= e(slugify($t['categoria'])) ?>">
                <?php if ($comparar): ?>
                    <div class="compare" data-compare>
                        <img class="compare__img" src="<?= e(url($t['despues'][0]['archivo'])) ?>" alt="<?= e(($t['despues'][0]['texto_alt'] ?: $t['titulo']) . ' — después') ?>" loading="lazy" decoding="async">
                        <div class="compare__before">
                            <img class="compare__img" src="<?= e(url($t['antes'][0]['archivo'])) ?>" alt="<?= e(($t['antes'][0]['texto_alt'] ?: $t['titulo']) . ' — antes') ?>" loading="lazy" decoding="async">
                        </div>
                        <span class="compare__tag compare__tag--before">Antes</span>
                        <span class="compare__tag compare__tag--after">Después</span>
                        <span class="compare__handle" aria-hidden="true"></span>
                        <input class="compare__range" type="range" min="0" max="100" value="50" aria-label="Comparar antes y después: <?= e($t['titulo']) ?>">
                    </div>
                <?php else: ?>
                    <button type="button" class="work__open" data-lightbox='<?= e(json_encode($fotosLightbox, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) ?>' data-caption="<?= e($t['titulo']) ?>" aria-label="Ver fotos ampliadas: <?= e($t['titulo']) ?>">
                        <img src="<?= e(url($t['portada']['archivo'])) ?>" alt="<?= e($t['portada']['texto_alt'] ?: $t['titulo']) ?>" loading="lazy" decoding="async">
                        <span class="work__zoom"><?= icono('expand') ?></span>
                        <?php if (count($t['fotos']) > 1): ?><span class="work__count"><?= count($t['fotos']) ?> fotos</span><?php endif; ?>
                    </button>
                <?php endif; ?>
                <figcaption class="work__caption">
                    <span class="work__cat"><?= e($t['categoria']) ?></span>
                    <h3 class="work__title"><?= e($t['titulo']) ?></h3>
                    <?php if ($t['vehiculo']): ?><p class="work__vehicle"><?= e($t['vehiculo']) ?></p><?php endif; ?>
                    <?php if ($t['descripcion']): ?><p class="work__desc"><?= e($t['descripcion']) ?></p><?php endif; ?>
                    <?php if ($comparar): ?>
                        <button type="button" class="link-arrow work__more" data-lightbox='<?= e(json_encode($fotosLightbox, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) ?>' data-caption="<?= e($t['titulo']) ?>">Ver fotos <?= icono('expand') ?></button>
                    <?php endif; ?>
                </figcaption>
            </figure>
        <?php endforeach; ?>
    </div>
    <?php
    return (string) ob_get_clean();
}

/** Bloque con los datos de contacto. */
function componente_datos_contacto(): string
{
    $wa = whatsapp_link();
    $ig = instagram_link();
    ob_start(); ?>
    <ul class="contact-list">
        <?php if ($wa): ?>
        <li>
            <span class="contact-list__icon"><?= icono('whatsapp') ?></span>
            <div><span class="contact-list__label">WhatsApp</span>
                <a href="<?= e($wa) ?>" target="_blank" rel="noopener"><?= e(config('telefono_visible') ?: 'Enviar mensaje') ?></a></div>
        </li>
        <?php endif; ?>
        <?php if ($ig): ?>
        <li>
            <span class="contact-list__icon"><?= icono('instagram') ?></span>
            <div><span class="contact-list__label">Instagram</span>
                <a href="<?= e($ig) ?>" target="_blank" rel="noopener">@<?= e(instagram_usuario()) ?></a></div>
        </li>
        <?php endif; ?>
        <?php if (config('email')): ?>
        <li>
            <span class="contact-list__icon"><?= icono('mail') ?></span>
            <div><span class="contact-list__label">Email</span>
                <a href="mailto:<?= e(config('email')) ?>"><?= e(config('email')) ?></a></div>
        </li>
        <?php endif; ?>
        <li>
            <span class="contact-list__icon"><?= icono('pin') ?></span>
            <div><span class="contact-list__label">Ubicación</span>
                <span><?= e(config('direccion') ? config('direccion') . ' · ' . config('ubicacion') : config('ubicacion')) ?></span></div>
        </li>
        <?php if (config('horarios_texto')): ?>
        <li>
            <span class="contact-list__icon"><?= icono('clock') ?></span>
            <div><span class="contact-list__label">Atención</span>
                <span><?= e_nl(config('horarios_texto')) ?></span></div>
        </li>
        <?php endif; ?>
        <?php if (config_bool('retiro_domicilio') && config('retiro_domicilio_texto')): ?>
        <li>
            <span class="contact-list__icon"><?= icono('truck') ?></span>
            <div><span class="contact-list__label">Retiro a domicilio</span>
                <span><?= e(config('retiro_domicilio_texto')) ?></span></div>
        </li>
        <?php endif; ?>
    </ul>
    <?php
    return (string) ob_get_clean();
}

/** Formulario de contacto (consultas). */
function componente_form_contacto(): string
{
    ob_start(); ?>
    <form class="form card-form" action="<?= e(url('contacto.php')) ?>" method="post" novalidate data-validate>
        <?= csrf_field() ?>
        <input type="hidden" name="accion" value="consulta">
        <div class="hp" aria-hidden="true"><label>No completar <input type="text" name="sitio_web" tabindex="-1" autocomplete="off"></label></div>
        <div class="form__grid">
            <div class="field">
                <label for="c-nombre">Nombre y apellido</label>
                <input id="c-nombre" name="nombre" type="text" required maxlength="120" autocomplete="name" value="<?= e(old('nombre')) ?>">
            </div>
            <div class="field">
                <label for="c-tel">Teléfono</label>
                <input id="c-tel" name="telefono" type="tel" required maxlength="30" inputmode="tel" autocomplete="tel" placeholder="Ej.: 298 4123456" value="<?= e(old('telefono')) ?>">
            </div>
            <div class="field field--full">
                <label for="c-email">Email <span class="optional">(opcional)</span></label>
                <input id="c-email" name="email" type="email" maxlength="150" autocomplete="email" value="<?= e(old('email')) ?>">
            </div>
            <div class="field field--full">
                <label for="c-msg">Tu consulta</label>
                <textarea id="c-msg" name="mensaje" rows="4" required minlength="10" maxlength="2000" placeholder="Contanos qué necesitás para tu vehículo"><?= e(old('mensaje')) ?></textarea>
            </div>
        </div>
        <button class="btn btn--primary" type="submit">Enviar consulta <?= icono('arrow') ?></button>
    </form>
    <?php
    return (string) ob_get_clean();
}
