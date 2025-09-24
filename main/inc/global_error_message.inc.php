<?php
/* For licensing terms, see /license.txt */

/**
 * This script displays error messages on fatal errors during initialization.
 *
 * @package chamilo.include
 *
 * @author Ivan Tcholakov, 2009-2010
 */
$Organisation = '<a href="http://www.chamilo.org" target="_blank">Chamilo Homepage</a>';
$PoweredBy = 'Powered by <a href="http://www.chamilo.org" target="_blank"> Chamilo </a> &copy; '.date('Y');

/**
 * English language variables.
 */

// Sections.
$SectionSystemRequirementsProblem = 'System requirements problem';
$SectionInstallation = 'Installation';
$SectionDatabaseUnavailable = 'Database is unavailable';
$SectionTechnicalIssues = 'Technical issues';
$SectionProtection = 'Protection measure';

// Error code.
$ErrorCode = 'Error code';

// Error code 1.
$IncorrectPhpVersionTitle = 'Incorrect PHP version';
$IncorrectPhpVersionDescription = 'Warning: we have detected that your version of PHP is %s1. To install Chamilo, you need to have PHP %s2 or superior. If you don\'t know what we\'re talking about, please contact your hosting provider or your support team.
    %s3 Read the installation guide.';

// Error code 2.
$InstallationTitle = 'Chamilo has not been installed';
$InstallationDescription = 'Click to INSTALL Chamilo %s or read the installation guide';

// Error code 3.
// Error code 4.
// Error code 5.
$DatabaseUnavailableTitle = 'Database is unavailable';
$DatabaseUnavailableDescription = 'This portal is currently experiencing database issues. Please report this to the portal administrator. Thank you for your help.';

// Error code 6.
$AlreadyInstalledTitle = 'Chamilo has already been installed';
$AlreadyInstalledDescription = 'The system has already been installed. In order to protect its contents, we have to prevent you from starting the installation script again. Please return to the main page.';

// Unspecified error.
$TechnicalIssuesTitle = 'Technical issues';
$TechnicalIssuesDescription = 'This portal is currently experiencing technical issues. Please report this to the portal administrator. Thank you for your help.';

if (is_int($global_error_code) && $global_error_code > 0) {
    if (class_exists('Template') && function_exists('api_get_configuration_value')) {
        $theme = Template::getThemeFallback().'/';
    } else {
        $theme = 'chamilo';
    }

    $root_rel = '';
    $installation_guide_url = $root_rel.'documentation/installation_guide.html';

    $css_path = 'app/Resources/public/css/';
    $css_web_assets = 'web/assets/';
    $css_web_path = 'web/css/';
    $themePath = $css_path.'themes/'.$theme.'/default.css';
    $bootstrap_file = $css_web_assets.'bootstrap/dist/css/bootstrap.min.css';
    $css_base_file = $css_web_path.'base.css';

    $css_list = [$bootstrap_file, $css_base_file, $themePath];

    $web_img = 'main/img';
    $root_sys = str_replace('\\', '/', realpath(__DIR__.'/../../')).'/';

    $css_def = '';
    foreach ($css_list as $cssFile) {
        $cssFile = $root_sys.$cssFile;
        if (file_exists($cssFile)) {
            $css_def .= file_get_contents($cssFile);
        }
    }

    $css_def = str_replace("themes/$theme/", $css_web_path."themes/$theme/", $css_def);

    $global_error_message = [];

    switch ($global_error_code) {
        case 1:
            $global_error_message['section'] = $SectionSystemRequirementsProblem;
            $global_error_message['title'] = $IncorrectPhpVersionTitle;
            $php_version = function_exists('phpversion') ? phpversion() : (defined('PHP_VERSION') ? PHP_VERSION : '');
            $php_version = empty($php_version) ? '' : '(PHP '.$php_version.')';
            $IncorrectPhpVersionDescription = str_replace('%s1', $php_version, $IncorrectPhpVersionDescription);
            $IncorrectPhpVersionDescription = str_replace('%s2', REQUIRED_PHP_VERSION, $IncorrectPhpVersionDescription);
            $pos = strpos($IncorrectPhpVersionDescription, '%s3');
            if ($pos !== false) {
                $length = strlen($IncorrectPhpVersionDescription);
                $read_installation_guide = substr($IncorrectPhpVersionDescription, $pos + 3, $length);
                $IncorrectPhpVersionDescription = substr($IncorrectPhpVersionDescription, 0, $pos);
                $IncorrectPhpVersionDescription .= '<br /><a class="btn btn-default" href="'.$installation_guide_url.'" target="_blank">'.$read_installation_guide.'</a>';
            }
            $global_error_message['description'] = $IncorrectPhpVersionDescription;
            break;
        case 2:
            require __DIR__.'/../install/version.php';
            $global_error_message['section'] = $SectionInstallation;
            $global_error_message['title'] = $InstallationTitle;
            if (($pos = strpos($InstallationDescription, '%s')) === false) {
                $InstallationDescription = 'Click to INSTALL Chamilo %s or read the installation guide';
            }
            $read_installation_guide = substr($InstallationDescription, $pos + 2);
            $versionStatus = (!empty($new_version_status) && $new_version_status != 'stable' ? $new_version_status : '');
            $InstallationDescription = '<form action="'.$root_rel.'main/install/index.php" method="get">
            <div class="row">
                    <div class="col-md-12">
                    <div class="office">
                    <h2 class="title">Welcome to the Chamilo '.$new_version.' '.$new_version_status.' installation wizard</h2>
                    <p class="text">Let\'s start hunting skills down with Chamilo LMS! This wizard will guide you through the Chamilo installation and configuration process.</p>
                          <p class="download-info">
                              <button class="btn btn-primary btn-lg" type="submit" value="INSTALL Chamilo" ><i class="fa fa-download" aria-hidden="true"></i> Install Chamilo</button>
                              <a class="btn btn-success btn-lg" href="'.$installation_guide_url.'" target="_blank"> '.$read_installation_guide.'</a>
                          </p>
                    </div>
                </div>
            </div>
            </form>';
            $global_error_message['description'] = $InstallationDescription;
            break;
        case 3:
        case 4:
        case 5:
            $global_error_message['section'] = $SectionDatabaseUnavailable;
            $global_error_message['title'] = 'Layanan Sedang Tidak Tersedia';
            $global_error_message['description'] = '
                <div class="error-container">
                    <div class="error-icon-wrapper">
                        <i class="fa fa-database error-icon"></i>
                    </div>
                    <h3 class="error-title">Oops! Sistem Sedang Mengalami Gangguan</h3>
                    <div class="error-message">
                        <p>Maaf, sistem sedang mengalami gangguan teknis sementara. Tim kami sedang bekerja keras untuk memperbaikinya.</p>
                    </div>
                    <div class="error-suggestions">
                        <h4><i class="fa fa-lightbulb-o"></i> Yang dapat Anda lakukan:</h4>
                        <ul>
                            <li><i class="fa fa-refresh"></i> Refresh halaman ini dalam beberapa menit</li>
                            <li><i class="fa fa-clock-o"></i> Coba lagi dalam 5-10 menit</li>
                            <li><i class="fa fa-envelope"></i> Hubungi administrator jika masalah berlanjut</li>
                        </ul>
                    </div>
                    <div class="error-actions">
                        <button onclick="location.reload()" class="btn btn-primary">
                            <i class="fa fa-refresh"></i> Coba Lagi
                        </button>
                        <a href="/" class="btn btn-default">
                            <i class="fa fa-home"></i> Kembali ke Beranda
                        </a>
                    </div>
                </div>';
            break;
        case 6:
            $global_error_message['section'] = $SectionProtection;
            $global_error_message['title'] = $AlreadyInstalledTitle;
            $global_error_message['description'] = $AlreadyInstalledDescription;
            break;
        default:
            $global_error_message['section'] = $SectionTechnicalIssues;
            $global_error_message['title'] = 'Terjadi Masalah Teknis';
            $global_error_message['description'] = '
                <div class="error-container">
                    <div class="error-icon-wrapper">
                        <i class="fa fa-exclamation-triangle error-icon"></i>
                    </div>
                    <h3 class="error-title">Ups! Ada Masalah Teknis</h3>
                    <div class="error-message">
                        <p>Sistem mengalami kendala teknis yang tidak terduga. Tim teknis kami sudah diberitahu dan sedang menangani masalah ini.</p>
                    </div>
                    <div class="error-suggestions">
                        <h4><i class="fa fa-lightbulb-o"></i> Langkah selanjutnya:</h4>
                        <ul>
                            <li><i class="fa fa-refresh"></i> Refresh halaman untuk mencoba lagi</li>
                            <li><i class="fa fa-arrow-left"></i> Kembali ke halaman sebelumnya</li>
                            <li><i class="fa fa-support"></i> Laporkan masalah jika terus terjadi</li>
                        </ul>
                    </div>
                    <div class="error-actions">
                        <button onclick="location.reload()" class="btn btn-primary">
                            <i class="fa fa-refresh"></i> Muat Ulang
                        </button>
                        <button onclick="history.back()" class="btn btn-default">
                            <i class="fa fa-arrow-left"></i> Kembali
                        </button>
                    </div>
                </div>';
            break;
    }

    $show_error_codes = defined('SHOW_ERROR_CODES') && SHOW_ERROR_CODES && $global_error_code != 2;
    $global_error_message['code'] = $show_error_codes ? $ErrorCode.': '.$global_error_code.'<br /><br />' : '';
    $global_error_message['details'] = empty($global_error_message['details']) ? '' : ($show_error_codes ? ': '.$global_error_message['details'] : $global_error_message['details']);
    $global_error_message['organisation'] = $Organisation;
    $global_error_message['powered_by'] = $PoweredBy;
    $global_error_message['encoding'] = 'UTF-8';
    $global_error_message['chamilo_logo'] = "data:image/png;base64,".base64_encode(file_get_contents($root_sys.'web/css/themes/'.$theme.'/images/header-logo.png'));
    $bgImage = base64_encode(file_get_contents("$root_sys/main/img/bg_space.png"));
    $bgMoon = base64_encode(file_get_contents("$root_sys/main/img/bg_moon_two.png"));
    $installChamiloImage = "data:image/png;base64,".base64_encode(file_get_contents("$root_sys/main/img/mr_chamilo_install.png"));
    $global_error_message['mr_chamilo'] = $installChamiloImage;

    if ($global_error_code == 2) {
        $global_error_message_page =
<<<EOM
<!DOCTYPE html>
<html>
		<head>
			<title>{TITLE}</title>
            <meta charset="{ENCODING}" />

            <style>
                $css_def
                html, body {min-height:100%; padding:0; margin:0;}

                #wrapper {padding:0; position:absolute; top:0; bottom:0; left:0; right:0;}
                @keyframes animatedBackground {
                    from { background-position: 0 0; }
                    to { background-position: 100% 0; }
                }
                @-webkit-keyframes animatedBackground {
                    from { background-position: 0 0; }
                    to { background-position: 100% 0; }
                }
                @-ms-keyframes animatedBackground {
                    from { background-position: 0 0; }
                    to { background-position: 100% 0; }
                }
                @-moz-keyframes animatedBackground {
                    from { background-position: 0 0; }
                    to { background-position: 100% 0; }
                }
                .install-home{
                    background-image: url("data:image/png;base64,$bgImage");
                    background-position: 0px 0px;
                    background-repeat: repeat;
                    animation: animatedBackground 40s linear infinite;
                    -ms-animation: animatedBackground 40s linear infinite;
                    -moz-animation: animatedBackground 40s linear infinite;
                    -webkit-animation: animatedBackground 40s linear infinite;
                }
                .installer{
                    background: url("data:image/png;base64,$bgMoon") no-repeat center 390px;
                }
                .avatar{
                    text-align: center;
                }
                .avatar .img-responsive{
                    display: initial;
                }
                .office{
                    padding: 10px 20px;
                    //background-color: rgba(35, 40, 56, 0.7);
                    background-color: rgba(0, 22, 48, 0.8);
                    border-radius: 5px;
                }
                @media (max-width: 480px) {
                    .download-info .btn-success{
                        margin-top: 10px;
                    }
                }
            </style>
		</head>
		<body class="install-home">
        <div id="wrapper" class="installer">
            <header>
                <div class="container">
                    <div class="row">
                        <div class="col-md-12">
                            <div class="logo">
			                <img src="{CHAMILO_LOGO}"/>
                            </div>
                        </div>
                    </div>
                </div>
            </header>
            <div id="content">
                <div class="container">
                    <div class="welcome-install">
                        <div class="avatar">
                            <img class="img-responsive" src="{MR_CHAMILO}"/>
                        </div>
                        <div class="row">
                            <div class="col-md-12">
                                <div class="office">
                                    <p class="text">
                                    {DESCRIPTION}
                                    {CODE}
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
		</body>
</html>
EOM;
    } else {
        $global_error_message_page =
<<<EOM
    <!DOCTYPE html>
        <html>
        <head>
            <title>{TITLE}</title>
            <meta charset="{ENCODING}" />
            <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no, shrink-to-fit=no" />
            <style>
            $css_def
            
            /* User-Friendly Error Styles */
            .error-container {
                max-width: 600px;
                margin: 0 auto;
                padding: 40px 20px;
                text-align: center;
                background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
                border-radius: 15px;
                box-shadow: 0 20px 40px rgba(0,0,0,0.1);
                color: white;
                font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            }
            
            .error-icon-wrapper {
                margin-bottom: 20px;
            }
            
            .error-icon {
                font-size: 80px;
                color: #fff;
                opacity: 0.9;
                animation: pulse 2s infinite;
                text-shadow: 0 0 20px rgba(255,255,255,0.3);
            }
            
            @keyframes pulse {
                0% { transform: scale(1); opacity: 0.9; }
                50% { transform: scale(1.05); opacity: 1; }
                100% { transform: scale(1); opacity: 0.9; }
            }
            
            .error-title {
                font-size: 28px;
                font-weight: 600;
                margin: 20px 0;
                text-shadow: 0 2px 4px rgba(0,0,0,0.1);
            }
            
            .error-message {
                background: rgba(255,255,255,0.1);
                padding: 20px;
                border-radius: 10px;
                margin: 20px 0;
                backdrop-filter: blur(10px);
            }
            
            .error-message p {
                font-size: 16px;
                line-height: 1.6;
                margin: 0;
            }
            
            .error-suggestions {
                text-align: left;
                background: rgba(255,255,255,0.05);
                padding: 20px;
                border-radius: 10px;
                margin: 20px 0;
            }
            
            .error-suggestions h4 {
                font-size: 18px;
                margin-bottom: 15px;
                text-align: center;
                color: #fff;
            }
            
            .error-suggestions ul {
                list-style: none;
                padding: 0;
                margin: 0;
            }
            
            .error-suggestions li {
                padding: 8px 0;
                font-size: 14px;
                display: flex;
                align-items: center;
            }
            
            .error-suggestions li i {
                margin-right: 10px;
                width: 16px;
                color: #ffd700;
            }
            
            .error-actions {
                margin-top: 30px;
            }
            
            .error-actions .btn {
                display: inline-block;
                padding: 12px 24px;
                margin: 0 10px;
                border: none;
                border-radius: 25px;
                font-size: 14px;
                font-weight: 600;
                text-decoration: none;
                transition: all 0.3s ease;
                cursor: pointer;
                box-shadow: 0 4px 15px rgba(0,0,0,0.2);
            }
            
            .error-actions .btn-primary {
                background: linear-gradient(45deg, #ff6b6b, #ee5a24);
                color: white;
            }
            
            .error-actions .btn-primary:hover {
                background: linear-gradient(45deg, #ee5a24, #ff6b6b);
                transform: translateY(-2px);
                box-shadow: 0 6px 20px rgba(0,0,0,0.3);
            }
            
            .error-actions .btn-default {
                background: rgba(255,255,255,0.2);
                color: white;
                border: 2px solid rgba(255,255,255,0.3);
            }
            
            .error-actions .btn-default:hover {
                background: rgba(255,255,255,0.3);
                transform: translateY(-2px);
                box-shadow: 0 6px 20px rgba(0,0,0,0.3);
            }
            
            .error-actions .btn i {
                margin-right: 8px;
            }
            
            /* Mobile-first responsive design */
            @media (max-width: 480px) {
                body {
                    padding: 10px;
                    margin: 0;
                }
                
                .error-container {
                    margin: 0;
                    padding: 25px 15px;
                    border-radius: 12px;
                    max-width: 100%;
                    width: calc(100% - 20px);
                    box-shadow: 0 15px 30px rgba(0,0,0,0.15);
                }
                
                .error-icon {
                    font-size: 50px;
                    margin-bottom: 15px;
                }
                
                .error-title {
                    font-size: 20px;
                    margin: 15px 0;
                    line-height: 1.3;
                }
                
                .error-message {
                    padding: 15px;
                    margin: 15px 0;
                    border-radius: 8px;
                }
                
                .error-message p {
                    font-size: 14px;
                    line-height: 1.5;
                }
                
                .error-suggestions {
                    padding: 15px;
                    margin: 15px 0;
                    border-radius: 8px;
                }
                
                .error-suggestions h4 {
                    font-size: 16px;
                    margin-bottom: 12px;
                }
                
                .error-suggestions li {
                    padding: 6px 0;
                    font-size: 13px;
                }
                
                .error-suggestions li i {
                    margin-right: 8px;
                    width: 14px;
                    font-size: 12px;
                }
                
                .error-actions {
                    margin-top: 20px;
                }
                
                .error-actions .btn {
                    display: block;
                    margin: 8px 0;
                    width: 100%;
                    padding: 12px 20px;
                    font-size: 13px;
                    border-radius: 20px;
                    min-height: 48px; /* Touch-friendly */
                    box-sizing: border-box;
                }
                
                .error-actions .btn i {
                    margin-right: 6px;
                }
            }
            
            /* Tablet responsive */
            @media (min-width: 481px) and (max-width: 768px) {
                .error-container {
                    margin: 15px;
                    padding: 35px 25px;
                    max-width: calc(100% - 30px);
                }
                
                .error-icon {
                    font-size: 70px;
                }
                
                .error-title {
                    font-size: 26px;
                }
                
                .error-message p {
                    font-size: 15px;
                }
                
                .error-suggestions h4 {
                    font-size: 17px;
                }
                
                .error-suggestions li {
                    font-size: 14px;
                }
                
                .error-actions .btn {
                    display: inline-block;
                    margin: 8px 5px;
                    width: auto;
                    min-width: 140px;
                    padding: 14px 24px;
                    font-size: 14px;
                }
            }
            
            /* Large mobile landscape */
            @media (max-width: 768px) and (orientation: landscape) {
                .error-container {
                    margin: 10px;
                    padding: 20px 25px;
                }
                
                .error-icon {
                    font-size: 60px;
                    margin-bottom: 12px;
                }
                
                .error-title {
                    font-size: 22px;
                    margin: 12px 0;
                }
                
                .error-message {
                    padding: 15px;
                    margin: 12px 0;
                }
                
                .error-message p {
                    font-size: 14px;
                }
                
                .error-suggestions {
                    padding: 15px;
                    margin: 12px 0;
                }
                
                .error-actions {
                    margin-top: 15px;
                }
                
                .error-actions .btn {
                    margin: 5px 8px;
                    padding: 10px 18px;
                    font-size: 13px;
                }
            }
            
            /* Very small screens */
            @media (max-width: 320px) {
                .error-container {
                    padding: 20px 12px;
                    width: calc(100% - 24px);
                }
                
                .error-icon {
                    font-size: 45px;
                }
                
                .error-title {
                    font-size: 18px;
                }
                
                .error-message p {
                    font-size: 13px;
                }
                
                .error-suggestions h4 {
                    font-size: 15px;
                }
                
                .error-suggestions li {
                    font-size: 12px;
                }
                
                .error-actions .btn {
                    padding: 10px 16px;
                    font-size: 12px;
                    min-height: 44px;
                }
            }
            
            /* Loading animation */
            .loading-spinner {
                border: 4px solid rgba(255,255,255,0.3);
                border-radius: 50%;
                border-top: 4px solid #fff;
                width: 40px;
                height: 40px;
                animation: spin 1s linear infinite;
                margin: 20px auto;
            }
            
            @keyframes spin {
                0% { transform: rotate(0deg); }
                100% { transform: rotate(360deg); }
            }
            </style>
        </head>
        <body>
        <div id="page-error">
            <div class="page-wrap">
                <header>
                    <div class="container">
                        <div class="row">
                            <div class="col-md-12">
                                <div class="logo">
                                    <img src="{CHAMILO_LOGO}"/>
                                </div>
                            </div>
                        </div>
                    </div>
                </header>
                <section id="menu-bar">
                <nav class="navbar navbar-default">
                    <div class="container">
                    <div class="navbar-header">
                        <button type="button" class="navbar-toggle collapsed" data-toggle="collapse" data-target="#menuone" aria-expanded="false">
                            <span class="sr-only">Toggle navigation</span>
                            <span class="icon-bar"></span>
                            <span class="icon-bar"></span>
                            <span class="icon-bar"></span>
                        </button>
                    </div>
                    <div class="collapse navbar-collapse" id="menuone">
                        <ul class="nav navbar-nav">
                            <li id="current" class="active tab-homepage"><a href="#" target="_self">Homepage</a></li>
                        </ul>
                    </div>
                    </div>
                </nav>
                </section>

                <section id="content-error">
                    <div class="container">
                        <div class="panel panel-default">
                        <div class="panel-body">
                            <div class="alert alert-danger" role="alert">
                                {DESCRIPTION}
                                {CODE}
                            </div>
                        </div>
                        </div>
                    </div>
                </section>
            </div>
        </div>
        </body>
</html>
EOM;
    }
    foreach ($global_error_message as $key => $value) {
        $global_error_message_page = str_replace('{'.strtoupper($key).'}', $value, $global_error_message_page);
    }
    header('Content-Type: text/html; charset='.$global_error_message['encoding']);
    exit($global_error_message_page);
}
