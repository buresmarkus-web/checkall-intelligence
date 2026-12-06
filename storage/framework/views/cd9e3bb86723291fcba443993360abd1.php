<!doctype html>
<html lang="de">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>CHECKALL Intelligence – Global Market &amp; Risk Intelligence Platform</title>
<meta name="description" content="CHECKALL Intelligence: Plattform für Markt- und Risikoanalysen mit Radaren für Frischware, Rohstoffe, Energie, Logistik und mehr.">
<link rel="stylesheet" href="<?php echo e(asset('css/portal.css')); ?>">
</head>
<body>
<?php ($radars = collect(config('radars'))); ?>
<?php ($hero = $radars->firstWhere('status', 'available')); ?>
<header class="nav"><div class="wrap">
    <a class="brand" href="#top"><i><svg aria-hidden="true" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="3.2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 12.5l5 5L20 6.5"/></svg></i><span>CHECKALL Intelligence</span></a>
    <nav aria-label="Hauptnavigation"><a href="#radare">Radare</a><a href="#engine">AI Engine</a><a href="#zugang">Zugang</a><a class="pill" href="/admin">Anmelden</a></nav>
</div></header>

<main id="top">
<section class="hero">
    <p class="eyebrow">Global Market &amp; Risk Intelligence Platform</p>
    <h1>CHECKALL<br>Intelligence</h1>
    <p class="lead">Markt- und Risikoanalysen aus verlässlichen Quellen – transparent bewertet, mit Quelle und Stand.</p>
    <div class="cta"><a class="pill lg" href="#zugang">Zugang anfragen</a><a class="link" href="#radare">Radare ansehen ›</a></div>
</section>

<section class="icons" aria-label="Radare im Überblick">
    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::openLoop(); ?><?php endif; ?><?php $__currentLoopData = $radars; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $r): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::startLoopIteration(); ?><?php endif; ?><?php if (isset($component)) { $__componentOriginalb64a7cb14dc8cb8c2cfd229d333b4845 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalb64a7cb14dc8cb8c2cfd229d333b4845 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.radar-icon','data' => ['icon' => $r['icon'],'from' => $r['from'],'to' => $r['to'],'size' => 72]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('radar-icon'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['icon' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($r['icon']),'from' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($r['from']),'to' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($r['to']),'size' => 72]); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginalb64a7cb14dc8cb8c2cfd229d333b4845)): ?>
<?php $attributes = $__attributesOriginalb64a7cb14dc8cb8c2cfd229d333b4845; ?>
<?php unset($__attributesOriginalb64a7cb14dc8cb8c2cfd229d333b4845); ?>
<?php endif; ?>
<?php if (isset($__componentOriginalb64a7cb14dc8cb8c2cfd229d333b4845)): ?>
<?php $component = $__componentOriginalb64a7cb14dc8cb8c2cfd229d333b4845; ?>
<?php unset($__componentOriginalb64a7cb14dc8cb8c2cfd229d333b4845); ?>
<?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::endLoop(); ?><?php endif; ?><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::closeLoop(); ?><?php endif; ?>
</section>

<section id="radare" class="section">
    <h2>Die Radare.</h2>
    <p class="sub">Jedes Radar bewertet ein Risikothema mit eigener Methodik auf gemeinsamer Datenbasis.</p>
    <div class="bento">
        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::openLoop(); ?><?php endif; ?><?php $__currentLoopData = $radars; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $r): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::startLoopIteration(); ?><?php endif; ?>
            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($r['status'] === 'available'): ?>
            <article class="tile hero-tile">
                <div style="flex:1 1 240px;display:flex;flex-direction:column;justify-content:space-between;gap:24px">
                    <?php if (isset($component)) { $__componentOriginalb64a7cb14dc8cb8c2cfd229d333b4845 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalb64a7cb14dc8cb8c2cfd229d333b4845 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.radar-icon','data' => ['icon' => $r['icon'],'from' => $r['from'],'to' => $r['to'],'size' => 72]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('radar-icon'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['icon' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($r['icon']),'from' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($r['from']),'to' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($r['to']),'size' => 72]); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginalb64a7cb14dc8cb8c2cfd229d333b4845)): ?>
<?php $attributes = $__attributesOriginalb64a7cb14dc8cb8c2cfd229d333b4845; ?>
<?php unset($__attributesOriginalb64a7cb14dc8cb8c2cfd229d333b4845); ?>
<?php endif; ?>
<?php if (isset($__componentOriginalb64a7cb14dc8cb8c2cfd229d333b4845)): ?>
<?php $component = $__componentOriginalb64a7cb14dc8cb8c2cfd229d333b4845; ?>
<?php unset($__componentOriginalb64a7cb14dc8cb8c2cfd229d333b4845); ?>
<?php endif; ?>
                    <div><span class="state">Verfügbar</span><h3><?php echo e($r['name']); ?></h3><p style="font-size:19px"><?php echo e($r['subtitle']); ?></p><a class="btn" href="/admin">Radar öffnen</a></div>
                </div>
            </article>
            <?php else: ?>
            <article class="tile">
                <?php if (isset($component)) { $__componentOriginalb64a7cb14dc8cb8c2cfd229d333b4845 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalb64a7cb14dc8cb8c2cfd229d333b4845 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.radar-icon','data' => ['icon' => $r['icon'],'from' => $r['from'],'to' => $r['to'],'size' => 64]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('radar-icon'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['icon' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($r['icon']),'from' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($r['from']),'to' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($r['to']),'size' => 64]); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginalb64a7cb14dc8cb8c2cfd229d333b4845)): ?>
<?php $attributes = $__attributesOriginalb64a7cb14dc8cb8c2cfd229d333b4845; ?>
<?php unset($__attributesOriginalb64a7cb14dc8cb8c2cfd229d333b4845); ?>
<?php endif; ?>
<?php if (isset($__componentOriginalb64a7cb14dc8cb8c2cfd229d333b4845)): ?>
<?php $component = $__componentOriginalb64a7cb14dc8cb8c2cfd229d333b4845; ?>
<?php unset($__componentOriginalb64a7cb14dc8cb8c2cfd229d333b4845); ?>
<?php endif; ?>
                <div><h3><?php echo e($r['name']); ?></h3><p><?php echo e($r['subtitle']); ?></p><span class="state">In Planung</span></div>
            </article>
            <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::endLoop(); ?><?php endif; ?><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::closeLoop(); ?><?php endif; ?>
        <article class="tile dashed"><div></div><div><h3>Weitere Kategorien</h3><p style="margin:0">Die Plattform wächst um neue Radare.</p></div></article>
    </div>
</section>

<section id="engine" class="engine"><div class="wrap">
    <div style="display:flex;justify-content:center;margin-bottom:28px"><?php if (isset($component)) { $__componentOriginalb64a7cb14dc8cb8c2cfd229d333b4845 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalb64a7cb14dc8cb8c2cfd229d333b4845 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.radar-icon','data' => ['icon' => 'ai','from' => '#BF8CFF','to' => '#6E4BDB','size' => 88]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('radar-icon'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['icon' => 'ai','from' => '#BF8CFF','to' => '#6E4BDB','size' => 88]); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginalb64a7cb14dc8cb8c2cfd229d333b4845)): ?>
<?php $attributes = $__attributesOriginalb64a7cb14dc8cb8c2cfd229d333b4845; ?>
<?php unset($__attributesOriginalb64a7cb14dc8cb8c2cfd229d333b4845); ?>
<?php endif; ?>
<?php if (isset($__componentOriginalb64a7cb14dc8cb8c2cfd229d333b4845)): ?>
<?php $component = $__componentOriginalb64a7cb14dc8cb8c2cfd229d333b4845; ?>
<?php unset($__componentOriginalb64a7cb14dc8cb8c2cfd229d333b4845); ?>
<?php endif; ?></div>
    <p class="kicker">Gemeinsamer Kern</p>
    <h2>CHECKALL AI Engine.</h2>
    <p class="lead">Datenintegration · Risikobewertung · Einbindung von Prognosen · KI-gestützte Analyse mit Quellenbeleg</p>
    <div class="principles">
        <div><h3>Quelle und Stand</h3><p>Jede Zahl nennt Quelle, Periode und Abrufdatum. Veraltetes gilt als Lücke.</p></div>
        <div><h3>Datenlücke statt Ersatzwert</h3><p>Fehlt ein Wert, steht „Datenlücke“ mit Grund. Keine Null, keine Schätzung.</p></div>
        <div><h3>KI nur mit Beleg</h3><p>Die KI schreibt Texte, rechnet aber nicht im Score. Belege prüft der Code.</p></div>
    </div>
</div></section>

<section id="zugang" class="access"><div class="box">
    <h2>Zugang anfragen.</h2>
    <p class="sub">Die Radare sind nur nach Anmeldung nutzbar. Konten legt der Administrator an, eine Selbstregistrierung gibt es nicht.</p>
    <form action="#" method="post" onsubmit="return false"><!-- Versand folgt (Mailversand/Spamschutz noch nicht umgesetzt) -->
        <label>Name<input type="text" name="name"></label>
        <label>Unternehmen<input type="text" name="company"></label>
        <label>E-Mail<input type="email" name="email"></label>
        <label>Interessiert an<textarea name="interest" rows="3"></textarea></label>
        <button type="button" disabled title="Versand folgt">Anfrage senden</button>
    </form>
</div></section>
</main>

<footer><div class="wrap"><span>© CHECKALL Intelligence · checkall.at</span><span class="links"><a href="#top">Impressum</a><a href="#top">Datenschutz</a></span></div></footer>
</body>
</html>
<?php /**PATH /home/user/checkall-intelligence/resources/views/portal.blade.php ENDPATH**/ ?>