<?php
namespace Opencart\Catalog\Controller\Common;
/**
 * Class Home
 *
 * Can be called from $this->load->controller('common/home');
 *
 * @package Opencart\Catalog\Controller\Common
 */
class Home extends \Opencart\System\Engine\Controller {
	/**
	 * Index
	 *
	 * @return void
	 */
	public function index(): void {
		if ($this->load->controller('account/login.validate')) {
			//$this->session->data['redirect'] = $this->url->link('account/shareholder', 'language=' . $this->config->get('config_language'));

			//$this->response->redirect($this->url->link('account/login', 'language=' . $this->config->get('config_language'), true));
			$this->response->redirect($this->url->link('account/shareholder', 'language=' . $this->config->get('config_language') . '&customer_token=' . $this->session->data['customer_token'], true));
		}/* else {
			
		}*/

		$description = $this->config->get('config_description');
		$language_id = $this->config->get('config_language_id');

		$data['logo'] = HTTP_SERVER . 'image/catalog/log_fav.svg';

		$data['jquery'] = 'catalog/view/javascript/jquery/jquery-3.7.1.min.js';

		$data['home_url'] = $this->url->link('common/home', 'language=' . $this->config->get('config_language'), true);
		$data['features'] = $this->url->link('information/pms_features', 'language=' . $this->config->get('config_language'), true);
		$data['faq'] = $this->url->link('information/pms_faq', 'language=' . $this->config->get('config_language'), true);
		$data['contact'] = $this->url->link('information/pms_contact', 'language=' . $this->config->get('config_language'), true);
		$data['login'] = $this->url->link('account/login', 'language=' . $this->config->get('config_language'), true);
		$data['lead_save_url'] = $this->url->link('common/home.saveLead', 'language=' . $this->config->get('config_language'), true);

		if (isset($description[$language_id])) {
			$this->document->setTitle($description[$language_id]['meta_title']);
			$this->document->setDescription($description[$language_id]['meta_description']);
			$this->document->setKeywords($description[$language_id]['meta_keyword']);
		}

		$data['column_left'] = $this->load->controller('common/column_left');
		$data['column_right'] = $this->load->controller('common/column_right');
		$data['content_top'] = $this->load->controller('common/content_top');
		$data['content_bottom'] = $this->load->controller('common/content_bottom');
		$data['footer'] = $this->load->controller('common/footer');
		$data['header'] = $this->load->controller('common/header');

		$this->response->setOutput($this->load->view('common/home', $data));
	}

	/**
	 * Save homepage demo lead AND automatically create customer + project
	 */
	public function saveLead(): void {
		$this->load->language('common/home');

		$json = [];

		// ======================================================
		// READ & SANITIZE FORM DATA
		// ======================================================
		$name         = trim($this->request->post['name'] ?? '');
		$phone        = trim($this->request->post['phone'] ?? '');
		$project_name = trim($this->request->post['project_name'] ?? '');
		$project_type = trim($this->request->post['project_type'] ?? '');

		// ======================================================
		// VALIDATION
		// ======================================================
		if (mb_strlen($name) < 2) {
			$json['error']['name'] = 'আপনার পুরো নাম দিন।';
		}

		$clean_phone = preg_replace('/[\s\-\(\)]/', '', $phone);
		if (!preg_match('/^01[3-9]\d{8}$/', $clean_phone)) {
			$json['error']['phone'] = 'সঠিক মোবাইল নাম্বার দিন (যেমন 01XXXXXXXXX)।';
		}

		if ($project_name !== '' && mb_strlen($project_name) > 100) {
			$json['error']['project_name'] = 'প্রজেক্টের নাম ১০০ অক্ষরের মধ্যে হতে হবে।';
		}

		$allowed_types = ['new', 'ongoing', 'completed'];
		if (!in_array($project_type, $allowed_types, true)) {
			$json['error']['project_type'] = 'প্রজেক্টের ধরন নির্বাচন করুন।';
		}

		// ======================================================
		// DUPLICATE CHECK — same phone within last 60 seconds
		// ======================================================
		if (!$json) {
			$recent = $this->db->query("
				SELECT COUNT(*) AS total
				FROM `" . DB_PREFIX . "lead`
				WHERE phone = '" . $this->db->escape($clean_phone) . "'
				AND date_added >= (NOW() - INTERVAL 60 SECOND)
			");
			if ((int)$recent->row['total'] > 0) {
				$json['error']['warning'] = 'আপনি ইতিমধ্যেই একটি রিকোয়েস্ট পাঠিয়েছেন। অনুগ্রহ করে ১ মিনিট অপেক্ষা করুন।';
			}
		}

		// ======================================================
		// CHECK IF PHONE ALREADY REGISTERED AS CUSTOMER
		// ======================================================
		if (!$json) {
			$email_candidate = $clean_phone . '@gmail.com';

			$existing = $this->db->query("
				SELECT customer_id
				FROM `" . DB_PREFIX . "customer`
				WHERE email = '" . $this->db->escape($email_candidate) . "'
				LIMIT 1
			");

			if ($existing->num_rows) {
				$json['error']['phone'] = 'এই মোবাইল নাম্বার দিয়ে ইতিমধ্যেই একটি অ্যাকাউন্ট আছে। লগইন করুন বা পাসওয়ার্ড রিসেট করুন।';
			}
		}

		// ======================================================
		// START TRANSACTION
		// ======================================================
		if (!$json) {
			$this->db->query("START TRANSACTION");

			try {
				$email = $clean_phone . '@gmail.com';

				// ----------------------------------------------
				// STEP 1: Split full name into firstname / lastname
				// ----------------------------------------------
				$name_parts = preg_split('/\s+/', $name, 2);
				$firstname  = $name_parts[0] ?? $name;
				$lastname   = $name_parts[1] ?? '';

				// ----------------------------------------------
				// STEP 2: Create customer (Manager group)
				// Default password = '123456'
				// ----------------------------------------------
				$default_password_hash = password_hash('123456', PASSWORD_DEFAULT);

				$this->db->query("
					INSERT INTO `" . DB_PREFIX . "customer`
					SET `firstname`         = '" . $this->db->escape($firstname) . "',
						`lastname`          = '" . $this->db->escape($lastname) . "',
						`email`             = '" . $this->db->escape($email) . "',
						`telephone`         = '" . $this->db->escape($clean_phone) . "',
						`password`          = '" . $this->db->escape($default_password_hash) . "',
						`customer_group_id` = '1',
						`status`            = '1',
						`newsletter`        = '0',
						`safe`              = '1',
						`language_id`       = '" . (int)$this->config->get('config_language_id') . "',
						`store_id`          = '0',
						`ip`                = '" . $this->db->escape($this->request->server['REMOTE_ADDR'] ?? '') . "',
						`date_added`        = NOW()
				");
				$customer_id = $this->db->getLastId();

				// ----------------------------------------------
				// STEP 3: Create the project
				// ----------------------------------------------
				$total_shares = 50;        // sensible default
				$slug         = $this->generateSlug($project_name ?: ('project-' . $customer_id));
				$project_date = date('Y-m-d');

				$this->db->query("
					INSERT INTO `" . DB_PREFIX . "pms_project`
					SET `name`              = '" . $this->db->escape($project_name ?: ('Project #' . $customer_id)) . "',
						`description`       = '',
						`address`           = '',
						`city`              = '',
						`country`           = 'Bangladesh',
						`contact_email`     = '" . $this->db->escape($email) . "',
						`contact_phone`     = '" . $this->db->escape($clean_phone) . "',
						`total_shares`      = '" . (int)$total_shares . "',
						`status`            = 'planning',
						`is_active`         = '1',
						`theme_color`       = '#0B3C5D',
						`store_id`          = '0',
						`registration_date` = '" . $this->db->escape($project_date) . "',
						`fixed_maintenance_fee` = '0',
						`area_sq_ft`        = '0',
						`subscription_rate_per_apartment` = '25.00',
						`subscription_discount_type`  = 'none',
						`subscription_discount_value` = '0',
						`subscription_discount_reason`= '',
						`created_at`        = NOW()
				");
				$project_id = $this->db->getLastId();

				// ----------------------------------------------
				// STEP 4: Link customer → project
				// ----------------------------------------------
				$this->db->query("
					UPDATE `" . DB_PREFIX . "customer`
					SET `project_id` = '" . (int)$project_id . "'
					WHERE `customer_id` = '" . (int)$customer_id . "'
				");

				// ----------------------------------------------
				// STEP 5: Create trial subscription
				// ----------------------------------------------
				$this->load->model('pms/subscription_settings');
				$trial_days = (int)$this->model_pms_subscription_settings->getSetting('trial_days');
				if ($trial_days < 1) {
					$trial_days = 30;
				}

				$start_date = date('Y-m-d');
				$end_date   = date('Y-m-d', strtotime('+' . $trial_days . ' days'));

				$this->db->query("
					INSERT INTO `" . DB_PREFIX . "pms_project_subscription`
					SET `project_id`       = '" . (int)$project_id . "',
						`slug`             = '" . $this->db->escape($slug) . "',
						`duration_months`  = '1',
						`total_amount`     = '0',
						`start_date`       = '" . $this->db->escape($start_date) . "',
						`end_date`         = '" . $this->db->escape($end_date) . "',
						`status`           = 'active',
						`admin_override`   = '0',
						`created_at`       = NOW()
				");

				// ----------------------------------------------
				// STEP 6: Save the lead as 'converted'
				// ----------------------------------------------
				$this->db->query("
					INSERT INTO `" . DB_PREFIX . "lead`
					SET `name`           = '" . $this->db->escape($name) . "',
						`phone`          = '" . $this->db->escape($clean_phone) . "',
						`project_name`   = '" . $this->db->escape($project_name) . "',
						`project_type`   = '" . $this->db->escape($project_type) . "',
						`source`         = 'homepage_demo_form',
						`ip`             = '" . $this->db->escape($this->request->server['REMOTE_ADDR'] ?? '') . "',
						`user_agent`     = '" . $this->db->escape(substr($this->request->server['HTTP_USER_AGENT'] ?? '', 0, 255)) . "',
						`status`         = 'converted',
						`customer_id`    = '" . (int)$customer_id . "',
						`project_id`     = '" . (int)$project_id . "',
						`converted_at`   = NOW(),
						`date_added`     = NOW()
				");
				$lead_id = $this->db->getLastId();

				$this->db->query("COMMIT");

				// ----------------------------------------------
				// SUCCESS RESPONSE
				// ----------------------------------------------
				$json['success']      = 'ধন্যবাদ! আপনার অ্যাকাউন্ট তৈরি হয়েছে। এখন লগইন করুন।';
				$json['lead_id']      = $lead_id;
				$json['customer_id']  = $customer_id;
				$json['login_url']    = $this->url->link(
					'account/login',
					'language=' . $this->config->get('config_language'),
					true
				);
				$json['default_password'] = '123456';

			} catch (\Exception $e) {
				$this->db->query("ROLLBACK");
				$json['error']['warning'] = 'দুঃখিত, একটি সমস্যা হয়েছে। আবার চেষ্টা করুন।';
				// For debugging (remove in production):
				error_log('Maskan lead save error: ' . $e->getMessage());
			}
		}

		$this->response->addHeader('Content-Type: application/json');
		$this->response->setOutput(json_encode($json));
	}

	/**
	 * Helper: build a URL-friendly slug from project name
	 */
	private function generateSlug(string $text): string {
		$text = strtolower(trim($text));
		$text = preg_replace('/[^a-z0-9]+/', '-', $text);
		$text = trim($text, '-');
		if ($text === '') {
			$text = 'project-' . time();
		}
		return $text . '-' . substr(md5(uniqid('', true)), 0, 6);
	}
}
