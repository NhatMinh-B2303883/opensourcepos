<?php
/**
 * @var object $user_info
 * @var array $allowed_modules
 * @var CodeIgniter\HTTP\IncomingRequest $request
 * @var array $config
 */

use Config\Services;

$request = Services::request();
?>

<!doctype html>
<html lang="<?= current_language_code() ?>">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <base href="<?= base_url() ?>">
    <title><?= esc($config['company']) . ' | ' . lang('Common.powered_by', ['app' => 'OSPOS', 'version' => esc(config('App')->application_version)]) ?></title>
    <meta name="robots" content="noindex, nofollow">
    <link rel="shortcut icon" type="image/x-icon" href="images/favicon.ico">
    <?php
    $theme = $config['theme'] ?? '';
    if (!preg_match('/^[a-z0-9-]+$/D', $theme) || !is_file(FCPATH . "resources/bootswatch5/$theme/bootstrap.min.css")) {
        $theme = 'flatly';
    }
    ?>
    <link rel="stylesheet" href="resources/bootswatch5/<?= esc($theme, 'attr') ?>/bootstrap.min.css">
    <link rel="stylesheet" href="resources/bootstrap-icons/bootstrap-icons.min.css">

    <?php if (ENVIRONMENT == 'development' || get_cookie('debug') == 'true' || $request->getGet('debug') == 'true') : ?>
        <!-- inject:debug:css -->
        <!-- endinject -->
        <!-- inject:debug:js -->
        <!-- endinject -->
        <!-- inject:debug:deferred:js -->
        <!-- endinject -->
    <?php else : ?>
        <!-- inject:prod:css -->
        <!-- endinject -->
        <!-- inject:prod:js -->
        <!-- endinject -->
        <!-- inject:prod:deferred:js -->
        <!-- endinject -->
    <?php endif; ?>

    <?= view('partial/header_js') ?>
    <?= view('partial/lang_lines') ?>

    <style>
        html {
            overflow: auto;
        }
    </style>
</head>

<body>
    <div class="wrapper">
        <div class="topbar">
            <div class="container d-flex align-items-center justify-content-between gap-2 flex-wrap">
                <div>
                    <div id="liveclock"><?= date($config['dateformat'] . ' ' . $config['timeformat']) ?></div>
                </div>

                <div class="order-md-3">
                    <?= anchor("home/changePassword/{$user_info->person_id}", esc(html_entity_decode("{$user_info->first_name} {$user_info->last_name}", ENT_QUOTES | ENT_HTML5, 'UTF-8')), ['class' => 'modal-dlg', 'data-btn-submit' => lang('Common.submit'), 'title' => lang('Employees.change_password')]) ?>
                    <span>&nbsp;|&nbsp;</span>
                    <?= form_open('home/logout', ['id' => 'logout_form', 'style' => 'display: inline;']) ?>
                        <button type="submit" id="logout_button" class="btn-link" style="padding: 0; border: none; background: none; color: inherit;"><?= lang('Login.logout') ?></button>
                    <?= form_close() ?>
                </div>

                <div class="text-center">
                    <strong><?= esc($config['company']) ?></strong>
                </div>
            </div>
        </div>

        <nav class="navbar navbar-expand-lg bg-primary" data-bs-theme="dark" aria-label="OSPOS">
            <div class="container">
                <a class="navbar-brand" href="<?= site_url() ?>">OSPOS</a>
                <button type="button" class="navbar-toggler" data-bs-toggle="collapse" data-bs-target="#module-navigation"
                        aria-controls="module-navigation" aria-expanded="false" aria-label="Toggle navigation">
                    <span class="navbar-toggler-icon"></span>
                </button>

                <div id="module-navigation" class="collapse navbar-collapse">
                    <ul class="navbar-nav ms-auto flex-wrap">
                        <?php foreach ($allowed_modules as $module): ?>
                            <li class="<?= $module->module_id == $request->getUri()->getSegment(1) ? 'nav-item active' : 'nav-item' ?>">
                                <a href="<?= base_url($module->module_id) ?>" title="<?= lang("Module.$module->module_id") ?>" class="menu-icon nav-link">
                                    <img src="<?= base_url("images/menubar/$module->module_id.svg") ?>" style="border: none;" alt="Module Icon"><br>
                                    <?= lang('Module.' . $module->module_id) ?>
                                </a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            </div>
        </nav>

        <div class="container">
            <div class="row">
