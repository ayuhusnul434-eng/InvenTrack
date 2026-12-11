<nav class="navbar navbar-expand-lg bg-white border-bottom px-4 py-3">

    <div class="container-fluid">

        <div>
            <h5 class="fw-bold mb-0">
                <?php echo htmlspecialchars($page_title ?? 'Dashboard'); ?>
            </h5>

            <small class="text-muted">
                <?php echo htmlspecialchars($page_description ?? 'Ringkasan inventaris sekolah'); ?>
            </small>
        </div>

        <div class="ms-auto d-flex align-items-center gap-3">

            <div class="text-end">
                <span class="fw-semibold d-block">
                    <?php echo htmlspecialchars($_SESSION['name']); ?>
                </span>

                <small class="text-muted">
                    <?= $_SESSION['role'] === 'admin' ? 'Administrator' : 'Pengguna'; ?>
                </small>
            </div>

            <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center"
                 style="width: 42px; height: 42px;">
                <i class="bi bi-person-fill fs-5"></i>
            </div>

        </div>

    </div>

</nav>
