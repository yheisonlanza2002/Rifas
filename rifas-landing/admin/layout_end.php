        </div>
    </div>
    <!--end page wrapper-->

    <!--start overlay-->
    <div class="overlay toggle-icon"></div>
    <!--end overlay-->

    <a href="javaScript:;" class="back-to-top"><i class='bx bxs-up-arrow-alt'></i></a>
</div>
<!--end wrapper-->

<script src="../assets/js/jquery.min.js"></script>
<script src="../assets/js/bootstrap.bundle.min.js"></script>
<script src="../assets/plugins/simplebar/js/simplebar.min.js"></script>
<script src="../assets/plugins/metismenu/js/metisMenu.min.js"></script>
<script src="../assets/plugins/perfect-scrollbar/js/perfect-scrollbar.js"></script>
<?php if (!empty($extraJs)): foreach ((array) $extraJs as $js): ?>
    <script src="<?= e($js) ?>"></script>
<?php endforeach; endif; ?>
<script src="../assets/js/app.js"></script>
<?php if (!empty($pageScript)): ?>
    <script><?= $pageScript ?></script>
<?php endif; ?>
</body>
</html>
