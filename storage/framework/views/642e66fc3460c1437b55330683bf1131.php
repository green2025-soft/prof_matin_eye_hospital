<?php $__env->startSection('title', '404 - Not Found'); ?>

<?php $__env->startSection('content'); ?>
    <div class="row justify-content-center">
        <div class="col-12 col-md-8 col-lg-6">
            <section class="app-card p-4 p-md-5 text-center">
                <p class="display-5 fw-bold text-danger mb-2">404</p>
                <h1 class="h3 mb-2">Page Not Found</h1>
                <?php if(auth()->guard('web')->check()): ?>
                    <form action="<?php echo e(route('auth.logout')); ?>" method="POST">
                        <?php echo csrf_field(); ?>
                        <button class="btn btn-danger" type="submit">
                            <i class="fa-solid fa-arrow-right-from-bracket me-2" aria-hidden="true"></i>Sign out
                        </button>
                    </form>
                <?php else: ?>
                    <a class="btn btn-primary" href="<?php echo e(route('auth.login')); ?>">Sign in</a>
                <?php endif; ?>
            </section>
        </div>
    </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('core::layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\laragon\www\laravel_project\prof_matin_eye_hospital\resources\views/errors/404.blade.php ENDPATH**/ ?>