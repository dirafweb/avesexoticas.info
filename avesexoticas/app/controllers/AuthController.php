<?php
/**
 * Auth Controller
 * 
 * Handles user authentication, registration, and account management
 * 
 * @package AvesExoticas
 * @author  Development Team
 * @version 1.0.0
 */

namespace App\Controllers;

use App\Models\User;
use App\Utils\Validator;

class AuthController extends BaseController {
    /**
     * Show login form
     * 
     * @return void
     */
    public function showLoginForm() {
        // Redirect if already logged in
        if ($this->auth->isLoggedIn()) {
            $this->redirect('/dashboard');
        }
        
        $this->render('auth/login');
    }
    
    /**
     * Process login
     * 
     * @return void
     */
    public function login() {
        // Validate CSRF token
        if (!$this->validateCSRFToken($_POST['csrf_token'] ?? '')) {
            $this->setFlashMessage('error', 'Invalid security token');
            $this->redirect('/login');
            return;
        }
        
        $email = filter_input(INPUT_POST, 'email', FILTER_SANITIZE_EMAIL);
        $password = $_POST['password'] ?? '';
        $rememberMe = isset($_POST['remember_me']);
        
        // Validate inputs
        $validator = new Validator();
        $validator->validateEmail($email, 'Email is required and must be valid');
        $validator->validateRequired($password, 'Password is required');
        
        if ($validator->hasErrors()) {
            $this->setFlashMessage('error', $validator->getFirstError());
            $this->redirect('/login');
            return;
        }
        
        // Attempt to login
        try {
            $success = $this->auth->login($email, $password, $rememberMe);
            
            if ($success) {
                $user = $this->auth->getCurrentUser();
                $this->logger->info('User logged in', ['user_id' => $user['id']]);
                
                // Redirect based on user role
                if ($user['role'] === 'admin' || $user['role'] === 'editor') {
                    $this->redirect('/admin/dashboard');
                } else {
                    $this->redirect('/dashboard');
                }
            } else {
                // Log failed login attempt
                $this->logger->warning('Failed login attempt', ['email' => $email, 'ip' => $_SERVER['REMOTE_ADDR']]);
                
                $this->setFlashMessage('error', 'Invalid email or password');
                $this->redirect('/login');
            }
        } catch (\Exception $e) {
            $this->logger->error('Login error: ' . $e->getMessage());
            $this->setFlashMessage('error', 'An error occurred during login. Please try again.');
            $this->redirect('/login');
        }
    }
    
    /**
     * Process logout
     * 
     * @return void
     */
    public function logout() {
        $userId = $this->auth->getCurrentUser()['id'] ?? null;
        
        $this->auth->logout();
        
        if ($userId) {
            $this->logger->info('User logged out', ['user_id' => $userId]);
        }
        
        $this->setFlashMessage('success', 'You have been logged out successfully');
        $this->redirect('/login');
    }
    
    /**
     * Show registration form
     * 
     * @return void
     */
    public function showRegisterForm() {
        // Redirect if already logged in
        if ($this->auth->isLoggedIn()) {
            $this->redirect('/dashboard');
        }
        
        $this->render('auth/register');
    }
    
    /**
     * Process registration
     * 
     * @return void
     */
    public function register() {
        // Validate CSRF token
        if (!$this->validateCSRFToken($_POST['csrf_token'] ?? '')) {
            $this->setFlashMessage('error', 'Invalid security token');
            $this->redirect('/register');
            return;
        }
        
        // Sanitize inputs
        $username = $this->security->sanitizeInput($_POST['username'] ?? '');
        $email = filter_input(INPUT_POST, 'email', FILTER_SANITIZE_EMAIL);
        $password = $_POST['password'] ?? '';
        $passwordConfirm = $_POST['password_confirm'] ?? '';
        
        // Validate inputs
        $validator = new Validator();
        $validator->validateRequired($username, 'Username is required');
        $validator->validateMinLength($username, 3, 'Username must be at least 3 characters');
        $validator->validateMaxLength($username, 50, 'Username cannot exceed 50 characters');
        $validator->validateEmail($email, 'A valid email is required');
        $validator->validateRequired($password, 'Password is required');
        $validator->validateMinLength($password, 8, 'Password must be at least 8 characters');
        $validator->validateMatches($password, $passwordConfirm, 'Passwords do not match');
        
        if ($validator->hasErrors()) {
            $this->setFlashMessage('error', $validator->getFirstError());
            $this->redirect('/register');
            return;
        }
        
        // Check if user already exists
        $userModel = new User();
        if ($userModel->findByEmail($email)) {
            $this->setFlashMessage('error', 'A user with this email already exists');
            $this->redirect('/register');
            return;
        }
        
        if ($userModel->findByUsername($username)) {
            $this->setFlashMessage('error', 'This username is already taken');
            $this->redirect('/register');
            return;
        }
        
        // Create user
        try {
            $userId = $userModel->create([
                'username' => $username,
                'email' => $email,
                'password' => $this->security->hashPassword($password),
                'role' => 'user', // Default role
                'status' => 'active'
            ]);
            
            if ($userId) {
                $this->logger->info('New user registered', ['user_id' => $userId]);
                
                // Auto login after registration
                $this->auth->login($email, $password);
                
                $this->setFlashMessage('success', 'Registration successful! Welcome to AvesExoticas.info');
                $this->redirect('/dashboard');
            } else {
                $this->setFlashMessage('error', 'Failed to create user account');
                $this->redirect('/register');
            }
        } catch (\Exception $e) {
            $this->logger->error('Registration error: ' . $e->getMessage());
            $this->setFlashMessage('error', 'An error occurred during registration. Please try again.');
            $this->redirect('/register');
        }
    }
    
    /**
     * Show forgot password form
     * 
     * @return void
     */
    public function showForgotPasswordForm() {
        $this->render('auth/forgot-password');
    }
    
    /**
     * Process forgot password request
     * 
     * @return void
     */
    public function forgotPassword() {
        // Validate CSRF token
        if (!$this->validateCSRFToken($_POST['csrf_token'] ?? '')) {
            $this->setFlashMessage('error', 'Invalid security token');
            $this->redirect('/forgot-password');
            return;
        }
        
        $email = filter_input(INPUT_POST, 'email', FILTER_SANITIZE_EMAIL);
        
        // Validate email
        $validator = new Validator();
        $validator->validateEmail($email, 'A valid email is required');
        
        if ($validator->hasErrors()) {
            $this->setFlashMessage('error', $validator->getFirstError());
            $this->redirect('/forgot-password');
            return;
        }
        
        // Check if user exists
        $userModel = new User();
        $user = $userModel->findByEmail($email);
        
        if (!$user) {
            // Don't reveal that the user doesn't exist, just show the same message
            $this->setFlashMessage('success', 'If your email is registered, you will receive password reset instructions shortly');
            $this->redirect('/login');
            return;
        }
        
        // Generate and store reset token
        try {
            $token = $this->security->generateRandomToken();
            $expiry = date('Y-m-d H:i:s', strtotime('+1 hour'));
            
            $userModel->updatePasswordResetToken($user['id'], $token, $expiry);
            
            // Send reset email (implementation would depend on your mail service)
            $resetUrl = $_SERVER['HTTP_HOST'] . '/reset-password?token=' . $token;
            // $this->mailService->sendPasswordResetEmail($email, $resetUrl);
            
            $this->logger->info('Password reset requested', ['user_id' => $user['id']]);
            
            $this->setFlashMessage('success', 'If your email is registered, you will receive password reset instructions shortly');
            $this->redirect('/login');
        } catch (\Exception $e) {
            $this->logger->error('Password reset error: ' . $e->getMessage());
            $this->setFlashMessage('error', 'An error occurred processing your request. Please try again.');
            $this->redirect('/forgot-password');
        }
    }
    
    /**
     * Show reset password form
     * 
     * @return void
     */
    public function showResetPasswordForm() {
        $token = $_GET['token'] ?? '';
        
        if (empty($token)) {
            $this->setFlashMessage('error', 'Invalid password reset token');
            $this->redirect('/login');
            return;
        }
        
        // Validate token
        $userModel = new User();
        $user = $userModel->findByResetToken($token);
        
        if (!$user || strtotime($user['reset_token_expiry']) < time()) {
            $this->setFlashMessage('error', 'Password reset token is invalid or has expired');
            $this->redirect('/login');
            return;
        }
        
        $this->render('auth/reset-password', ['token' => $token]);
    }
    
    /**
     * Process reset password
     * 
     * @return void
     */
    public function resetPassword() {
        // Validate CSRF token
        if (!$this->validateCSRFToken($_POST['csrf_token'] ?? '')) {
            $this->setFlashMessage('error', 'Invalid security token');
            $this->redirect('/login');
            return;
        }
        
        $token = $_POST['token'] ?? '';
        $password = $_POST['password'] ?? '';
        $passwordConfirm = $_POST['password_confirm'] ?? '';
        
        // Validate inputs
        $validator = new Validator();
        $validator->validateRequired($token, 'Token is required');
        $validator->validateRequired($password, 'Password is required');
        $validator->validateMinLength($password, 8, 'Password must be at least 8 characters');
        $validator->validateMatches($password, $passwordConfirm, 'Passwords do not match');
        
        if ($validator->hasErrors()) {
            $this->setFlashMessage('error', $validator->getFirstError());
            $this->redirect('/reset-password?token=' . urlencode($token));
            return;
        }
        
        // Validate token and get user
        $userModel = new User();
        $user = $userModel->findByResetToken($token);
        
        if (!$user || strtotime($user['reset_token_expiry']) < time()) {
            $this->setFlashMessage('error', 'Password reset token is invalid or has expired');
            $this->redirect('/login');
            return;
        }
        
        // Update password
        try {
            $userModel->updatePassword($user['id'], $this->security->hashPassword($password));
            
            // Clear the reset token
            $userModel->clearPasswordResetToken($user['id']);
            
            $this->logger->info('Password reset completed', ['user_id' => $user['id']]);
            
            $this->setFlashMessage('success', 'Your password has been reset successfully. You can now log in with your new password.');
            $this->redirect('/login');
        } catch (\Exception $e) {
            $this->logger->error('Password reset error: ' . $e->getMessage());
            $this->setFlashMessage('error', 'An error occurred resetting your password. Please try again.');
            $this->redirect('/reset-password?token=' . urlencode($token));
        }
    }
    
    /**
     * Show user profile
     * 
     * @return void
     */
    public function showProfile() {
        $this->requireAuth();
        
        $user = $this->auth->getCurrentUser();
        
        // Get additional user data if needed
        $userModel = new User();
        $userDetails = $userModel->findById($user['id']);
        
        $this->render('auth/profile', [
            'user' => $userDetails
        ]);
    }
    
    /**
     * Update user profile
     * 
     * @return void
     */
    public function updateProfile() {
        $this->requireAuth();
        
        // Validate CSRF token
        if (!$this->validateCSRFToken($_POST['csrf_token'] ?? '')) {
            $this->setFlashMessage('error', 'Invalid security token');
            $this->redirect('/profile');
            return;
        }
        
        $user = $this->auth->getCurrentUser();
        
        // Sanitize inputs
        $username = $this->security->sanitizeInput($_POST['username'] ?? '');
        $email = filter_input(INPUT_POST, 'email', FILTER_SANITIZE_EMAIL);
        $currentPassword = $_POST['current_password'] ?? '';
        $newPassword = $_POST['new_password'] ?? '';
        $newPasswordConfirm = $_POST['new_password_confirm'] ?? '';
        
        // Validate inputs
        $validator = new Validator();
        $validator->validateRequired($username, 'Username is required');
        $validator->validateMinLength($username, 3, 'Username must be at least 3 characters');
        $validator->validateMaxLength($username, 50, 'Username cannot exceed 50 characters');
        $validator->validateEmail($email, 'A valid email is required');
        
        // Check if changing password
        $changingPassword = !empty($currentPassword) || !empty($newPassword) || !empty($newPasswordConfirm);
        
        if ($changingPassword) {
            $validator->validateRequired($currentPassword, 'Current password is required to change password');
            $validator->validateRequired($newPassword, 'New password is required');
            $validator->validateMinLength($newPassword, 8, 'New password must be at least 8 characters');
            $validator->validateMatches($newPassword, $newPasswordConfirm, 'New passwords do not match');
        }
        
        if ($validator->hasErrors()) {
            $this->setFlashMessage('error', $validator->getFirstError());
            $this->redirect('/profile');
            return;
        }
        
        $userModel = new User();
        
        // Check if email exists and belongs to another user
        if ($email !== $user['email']) {
            $existingUser = $userModel->findByEmail($email);
            if ($existingUser && $existingUser['id'] !== $user['id']) {
                $this->setFlashMessage('error', 'This email is already in use by another account');
                $this->redirect('/profile');
                return;
            }
        }
        
        // Check if username exists and belongs to another user
        if ($username !== $user['username']) {
            $existingUser = $userModel->findByUsername($username);
            if ($existingUser && $existingUser['id'] !== $user['id']) {
                $this->setFlashMessage('error', 'This username is already taken');
                $this->redirect('/profile');
                return;
            }
        }
        
        // Verify current password if changing password
        if ($changingPassword) {
            if (!$this->security->verifyPassword($currentPassword, $user['password'])) {
                $this->setFlashMessage('error', 'Current password is incorrect');
                $this->redirect('/profile');
                return;
            }
        }
        
        // Update user
        try {
            $updateData = [
                'username' => $username,
                'email' => $email
            ];
            
            if ($changingPassword) {
                $updateData['password'] = $this->security->hashPassword($newPassword);
            }
            
            $userModel->update($user['id'], $updateData);
            
            $this->logger->info('User profile updated', ['user_id' => $user['id']]);
            
            // Update session data
            $this->auth->refreshUserSession($user['id']);
            
            $this->setFlashMessage('success', 'Your profile has been updated successfully');
            $this->redirect('/profile');
        } catch (\Exception $e) {
            $this->logger->error('Profile update error: ' . $e->getMessage());
            $this->setFlashMessage('error', 'An error occurred updating your profile. Please try again.');
            $this->redirect('/profile');
        }
    }
}