<?php $attributes ??= new \Illuminate\View\ComponentAttributeBag;

$__newAttributes = [];
$__propNames = \Illuminate\View\ComponentAttributeBag::extractPropNames((['icon', 'from', 'to', 'size' => 64]));

foreach ($attributes->all() as $__key => $__value) {
    if (in_array($__key, $__propNames)) {
        $$__key = $$__key ?? $__value;
    } else {
        $__newAttributes[$__key] = $__value;
    }
}

$attributes = new \Illuminate\View\ComponentAttributeBag($__newAttributes);

unset($__propNames);
unset($__newAttributes);

foreach (array_filter((['icon', 'from', 'to', 'size' => 64]), 'is_string', ARRAY_FILTER_USE_KEY) as $__key => $__value) {
    $$__key = $$__key ?? $__value;
}

$__defined_vars = get_defined_vars();

foreach ($attributes->all() as $__key => $__value) {
    if (array_key_exists($__key, $__defined_vars)) unset($$__key);
}

unset($__defined_vars, $__key, $__value); ?>
<div <?php echo e($attributes->class('squircle')); ?> style="width:<?php echo e($size); ?>px;height:<?php echo e($size); ?>px;border-radius:<?php echo e(round($size * 0.22)); ?>px;background:linear-gradient(180deg,<?php echo e($from); ?>,<?php echo e($to); ?>)">
    <svg aria-hidden="true" width="<?php echo e(round($size * 0.55)); ?>" height="<?php echo e(round($size * 0.55)); ?>" viewBox="0 0 24 24"><?php echo $__env->make('icons.'.$icon, array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?></svg>
</div>
<?php /**PATH /home/user/checkall-intelligence/resources/views/components/radar-icon.blade.php ENDPATH**/ ?>