<?php

namespace App\Controllers;

use CodeIgniter\Controller;
use CodeIgniter\HTTP\CLIRequest;
use CodeIgniter\HTTP\IncomingRequest;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;

/**
 * Class BaseController
 *
 * BaseController provides a convenient place for loading components
 * and performing functions that are needed by all your controllers.
 * Extend this class in any new controllers:
 *     class Home extends BaseController
 *
 * For security be sure to declare any new methods as protected or private.
 */
abstract class BaseController extends Controller
{
    /**
     * Instance of the main Request object.
     *
     * @var CLIRequest|IncomingRequest
     */
    protected $request;

    /**
     * An array of helpers to be loaded automatically upon
     * class instantiation. These helpers will be available
     * to all other controllers that extend BaseController.
     *
     * @var array
     */
    protected $helpers = ['form'];

    /**
     * Session instance (declared to avoid dynamic properties deprecation)
     *
     * @var \CodeIgniter\Session\SessionInterface|null
     */
    protected $session;

    /**
     * Current logged-in user data
     *
     * @var array|null
     */
    protected $currentUser = null;

    /**
     * Be sure to declare properties for any property fetch you initialized.
     * The creation of dynamic property is deprecated in PHP 8.2.
     */
    // protected $session;

    /**
     * @return void
     */
    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        // Do Not Edit This Line
        parent::initController($request, $response, $logger);

        // Preload any models, libraries, etc, here.

        // E.g.: $this->session = \Config\Services::session();
        $this->session = \Config\Services::session();

        // Load current user if logged in
        // Debug: log request and session user_id for troubleshooting form POSTs
        try {
            $uri = (string) $this->request->getUri();
            $method = $this->request->getMethod();
            $uid = $this->session->get('user_id');
            log_message('info', "BaseController::initController request={$method} uri={$uri} session_user_id=" . json_encode($uid));
        } catch (\Exception $e) {
            log_message('error', 'BaseController::initController logging failed: ' . $e->getMessage());
        }

        $this->currentUser = null;
        if ($this->session->get('user_id')) {
            $userModel = new \App\Models\UserModel();
            $this->currentUser = $userModel->find($this->session->get('user_id'));
            // Ensure session keys reflect the fresh current user data
            if ($this->currentUser) {
                $this->session->set('user_role', $this->currentUser['role'] ?? 'admin');
                $this->session->set('user_email', $this->currentUser['email'] ?? null);
                if (!empty($this->currentUser['teacher_id'])) {
                    $this->session->set('teacher_id', $this->currentUser['teacher_id']);
                }
            }
        }
    }
}
