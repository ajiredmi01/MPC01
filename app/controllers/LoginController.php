<?php
// app/controllers/LoginController.php
class LoginController {
	private $userModel;
	private $tokenModel;

	public function __construct() {
		require_once APP_PATH . '/app/models/UserModel.php';
		$this->userModel = new UserModel();

		require_once APP_PATH . '/app/models/LoginTokenModel.php';
		$this->tokenModel = new LoginTokenModel();
	}

	public function index() {
		require_once APP_PATH . '/app/views/login.php';
	}

	public function request() {
		$email = trim($_SESSION['post_login']['email'] ?? '');

		unset($_SESSION['error']);
		unset($_SESSION['success']);
		unset($_SESSION['debug']);

		if (empty($email) || !isset($email)) {
			$_SESSION['error'] = '[' . date('H:i:s') . '] Tidak ada data email dikirim.';
			sleep(5);
			header('Location: ' . BASE_URL . 'login');
			die;
		}

		if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
			$_SESSION['error'] = '[' . date('H:i:s') . '] Email tidak valid >> '. $_SESSION['post_email'] .' <<';
			sleep(5);
			header('Location: ' . BASE_URL . 'login');
			die;
		}

		$user = $this->userModel->getByEmail($email);
		if (!$user) {
			usleep(500000); // anti-brute
			$_SESSION['success'] = 'Jika email terdaftar, link login akan dikirim ke email Anda dalam beberapa detik.';
			header('Location: ' . BASE_URL . 'login');
			exit;
		}

		// CHECK RATE LIMITING
		$attemptCount = $this->tokenModel->getAttemptCount($user['id'], LOGIN_RATE_LIMIT_WINDOW_MINS);
		if ($this->tokenModel->isRateLimited($user['id'], LOGIN_RATE_LIMIT_PER_EMAIL, LOGIN_RATE_LIMIT_WINDOW_MINS)) {
			$_SESSION['error'] = 'Terlalu banyak percobaan login. Coba lagi dalam ' . LOGIN_RATE_LIMIT_WINDOW_MINS . ' menit.';
			sleep(2);
			header('Location: ' . BASE_URL . 'login');
			exit;
		}

		// Hapus token lama
		$this->tokenModel->deleteByUserId($user['id']);

		// Buat token
		$token = bin2hex(random_bytes(32));
		$expires = date('Y-m-d H:i:s', time() + (LOGIN_TOKEN_EXPIRE_MINS * 60));
		$this->tokenModel->create($user['id'], $token, $expires);

		// Buat login link
		$link = BASE_URL . 'login/verify?token=' . $token;

		// KIRIM EMAIL (jika EmailService tersedia)
		require_once APP_PATH . '/app/services/EmailService.php';
		$emailService = new EmailService();
		$emailSent = $emailService->sendLoginLink($email, $link, $user['name']);

		if ($emailSent) {
			$_SESSION['success'] = 'Link login telah dikirim ke email Anda (' . htmlspecialchars($email) . '). Periksa inbox atau folder spam.';
		} else {
			// Jika email gagal tapi di development mode, tampilkan debug link
			if (EMAIL_DEBUG_MODE) {
				$_SESSION['debug']['debug_link'] = '<hr><a href="'.$link.'" class="btn btn-sm btn-warning">Debug: Login Sekarang</a>';
				$_SESSION['debug']['debug_email'] = $email;
				$_SESSION['debug']['debug_name'] = $user['name'];
				$_SESSION['debug']['debug_mode'] = true;
				$_SESSION['success'] = 'Email Service sedang dalam mode DEBUG. Klik link di bawah untuk login.';
			} else {
				$_SESSION['error'] = 'Gagal mengirim email. Hubungi administrator.';
			}
		}

		header('Location: ' . BASE_URL . 'login');
		exit;
	}

	public function verify() {
		$token = $_GET['token'] ?? '';
		if (strlen($token) !== 64) die('Token tidak valid');

		$tokenData = $this->tokenModel->getByToken($token);
		if (!$tokenData || $tokenData['used'] || strtotime($tokenData['expires_at']) < time()) {
			die('Link kadaluarsa');
		}

		$this->tokenModel->markUsed($tokenData['id']);

		$user = $this->userModel->getById($tokenData['user_id']);
		if (!$user) die('User tidak ditemukan');

		// TAMBAH: login_expires = 30 menit dari sekarang
		$expires = time() + (60 * 60 * 24); // 30 menit
		$waktu = date('Y-m-d H:i:s', $expires);

		$token_api = bin2hex(random_bytes(48));

		$_SESSION['_user'] = [
			'user_id'		=> $user['id'],
			'user_name'		=> $user['name'],
			'roles'			=> $user['roles'],
			'user_email'	=> $user['email'] ?? '-',
			'user_desc'		=> $user['description'] ?? '-',
			'logged_in'		=> true,
			'login_time'	=> date('Y-m-d H:i:s'),
			'login_expires' => $expires,
			'login_expires_His' => $waktu,
			'token_api'		=> $token_api
		];

		// var_dump($_SESSION['_user']); die;

		// Di akhir verify() setelah set $_SESSION['_user']
		$redirect = $_SESSION['redirect_after_login'] ?? BASE_URL . 'dashboard';
		unset($_SESSION['redirect_after_login']);
		// header('Location: ' . $redirect);
		// exit;

		header('Location: ' . BASE_URL . 'dashboard');
		exit;
	}

	public function logout() {
		session_destroy();

		// Di controller yang butuh login, atau di middleware
		$_SESSION['redirect_after_login'] = $_SERVER['REQUEST_URI'] ?? BASE_URL . 'dashboard';
		header('Location: ' . BASE_URL . 'login');
		exit;
	}
}