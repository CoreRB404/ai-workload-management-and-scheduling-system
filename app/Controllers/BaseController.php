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
     * @var list<string>
     */
    protected $helpers = ['url', 'form'];

    /**
     * Be sure to declare properties for any property fetch you initialized.
     * The creation of dynamic property is deprecated in PHP 8.2.
     */
    protected $session;

    /**
     * @return void
     */
    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        // Do Not Edit This Line
        parent::initController($request, $response, $logger);

        // Preload any models, libraries, etc, here.
        $this->session = service('session');
    }

    /**
     * Check if user is authenticated
     */
    protected function isLoggedIn()
    {
        return $this->session->get('isLoggedIn') ?? false;
    }

    /**
     * Check if user has required role
     */
    protected function hasRole($requiredRole)
    {
        $userRole = $this->session->get('role');
        return $userRole === $requiredRole || $userRole === 'admin';
    }

    /**
     * Redirect to login if not authenticated
     * @return \CodeIgniter\HTTP\RedirectResponse|null
     */
    protected function requireAuth()
    {
        if (!$this->isLoggedIn()) {
            return redirect()->to('/auth/login');
        }
        return null;
    }

    /**
     * Require specific role
     * @return \CodeIgniter\HTTP\RedirectResponse|null
     */
    protected function requireRole($requiredRole)
    {
        $authCheck = $this->requireAuth();
        if ($authCheck) return $authCheck;

        if (!$this->hasRole($requiredRole)) {
            $this->session->setFlashdata('error', 'Access denied. Insufficient permissions.');
            return $this->redirectToDashboard();
        }
        return null;
    }

    /**
     * Redirect to appropriate dashboard based on role
     * @return \CodeIgniter\HTTP\RedirectResponse
     */
    protected function redirectToDashboard()
    {
        $role = $this->session->get('role');
        
        switch ($role) {
            case 'admin':
                return redirect()->to('/admin/dashboard');
            case 'teacher':
                return redirect()->to('/teacher/dashboard');
            case 'staff':
                return redirect()->to('/staff/dashboard');
            default:
                return redirect()->to('/auth/login');
        }
    }
}
