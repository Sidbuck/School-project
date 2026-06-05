<?php
require_once __DIR__ . '/../helpers/Auth.php';
require_once __DIR__ . '/../helpers/Mailer.php';
require_once __DIR__ . '/../config/Config.php';
require_once __DIR__ . '/../models/UserModel.php';
require_once __DIR__ . '/../views/AuthView.php';

class AuthController {

    private UserModel $users;

    public function __construct() {
        $this->users = new UserModel();
    }

    public function handle(string $action): void {
        match ($action) {
            'register' => $this->register(),
            'verify'   => $this->verify(),
            'login'    => $this->login(),
            'logout'   => $this->logout(),
            'profile'  => $this->profile(),
            default    => $this->index(),
        };
    }

    private function index(): void {
        if (Auth::isLoggedIn()) {
            header('Location: index.php?page=auth&action=profile'); exit;
        }
        header('Location: index.php?page=auth&action=login'); exit;
    }

    /* ------------------------------------------------------------------ */
    /*  Regisztracio                                                       */
    /* ------------------------------------------------------------------ */

    private function register(): void {
        if (Auth::isLoggedIn()) {
            header('Location: index.php?page=auth&action=profile'); exit;
        }

        $error = null;
        $successInfo = null;

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $email    = (string)($_POST['email']    ?? '');
            $name     = (string)($_POST['name']     ?? '');
            $password = (string)($_POST['password'] ?? '');
            $password2 = (string)($_POST['password2'] ?? '');

            try {
                if ($password !== $password2) {
                    throw new Exception('A ket jelszo nem egyezik.');
                }
                $info = $this->users->register($email, $name, $password);
                $verifyUrl = Mailer::baseUrl()
                    . '/index.php?page=auth&action=verify&token=' . $info['token'];

                $subject = '[' . Config::$appName . '] Regisztracio megerositese';
                $body    = "Kedves " . $info['name'] . "!\n\n"
                         . "Koszonjuk a regisztraciot a " . Config::$appName . " rendszerbe.\n"
                         . "Kerjuk, kattintson az alabbi linkre a regisztracio megerositesehez:\n\n"
                         . $verifyUrl . "\n\n"
                         . "Ha nem on regisztralt, hagyja figyelmen kivul ezt az e-mailt.\n";

                Mailer::send($info['email'], $subject, $body);

                $successInfo = [
                    'email'    => $info['email'],
                    'devLink'  => Config::$devMode ? $verifyUrl : null,
                ];
            } catch (Exception $e) {
                $error = $e->getMessage();
            }
        }

        renderAuthRegister($error, $successInfo, [
            'email' => $_POST['email'] ?? '',
            'name'  => $_POST['name']  ?? '',
        ]);
    }

    /* ------------------------------------------------------------------ */
    /*  Megerosites                                                        */
    /* ------------------------------------------------------------------ */

    private function verify(): void {
        $token   = (string)($_GET['token'] ?? '');
        $error   = null;
        $success = null;

        try {
            if ($token === '') throw new Exception('Hianyzo megerosito token.');
            $user    = $this->users->verifyByToken($token);
            $success = $user['email'];
        } catch (Exception $e) {
            $error = $e->getMessage();
        }
        renderAuthVerify($error, $success);
    }

    /* ------------------------------------------------------------------ */
    /*  Bejelentkezes                                                      */
    /* ------------------------------------------------------------------ */

    private function login(): void {
        if (Auth::isLoggedIn()) {
            header('Location: index.php?page=auth&action=profile'); exit;
        }
        $error = null;
        $notice = null;
        if (($_GET['err'] ?? '') === 'login_required') {
            $notice = 'A folytatashoz be kell jelentkeznie.';
        }
        if (($_GET['msg'] ?? '') === 'verified') {
            $notice = 'Sikeres megerosites. Most mar bejelentkezhet.';
        }
        if (($_GET['msg'] ?? '') === 'logged_out') {
            $notice = 'Sikeresen kijelentkezett.';
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $email    = (string)($_POST['email']    ?? '');
            $password = (string)($_POST['password'] ?? '');
            try {
                $user = $this->users->checkLogin($email, $password);
                Auth::login($user);
                header('Location: index.php'); exit;
            } catch (Exception $e) {
                $error = $e->getMessage();
            }
        }
        renderAuthLogin($error, $notice, $_POST['email'] ?? '');
    }

    /* ------------------------------------------------------------------ */
    /*  Kijelentkezes                                                      */
    /* ------------------------------------------------------------------ */

    private function logout(): void {
        Auth::logout();
        header('Location: index.php?page=auth&action=login&msg=logged_out'); exit;
    }

    /* ------------------------------------------------------------------ */
    /*  Sajat profil                                                       */
    /* ------------------------------------------------------------------ */

    private function profile(): void {
        Auth::requireLogin();
        $error   = null;
        $success = null;
        $user    = Auth::user();

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $name      = (string)($_POST['name']      ?? '');
            $password  = (string)($_POST['password']  ?? '');
            $password2 = (string)($_POST['password2'] ?? '');
            try {
                if ($password !== '' && $password !== $password2) {
                    throw new Exception('A ket jelszo nem egyezik.');
                }
                $this->users->updateProfile($user['id'], $name, $password);
                // Frissitsuk a session adatokat
                $fresh = $this->users->getById($user['id']);
                Auth::refresh($fresh);
                $success = 'Adatok sikeresen mentve.';
                $user = Auth::user();
            } catch (Exception $e) {
                $error = $e->getMessage();
            }
        }
        renderAuthProfile($user, $error, $success);
    }
}
