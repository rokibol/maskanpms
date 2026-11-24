<?php
namespace Opencart\Admin\Controller\Customer;

class Lead extends \Opencart\System\Engine\Controller {

    public function index(): void {
        $this->load->language('customer/lead');
        $this->document->setTitle($this->language->get('heading_title'));
        $this->load->model('customer/lead');

        $data['breadcrumbs'] = [];
        $data['breadcrumbs'][] = [
            'text' => $this->language->get('text_home'),
            'href' => $this->url->link('common/dashboard', 'user_token=' . $this->session->data['user_token'], true)
        ];
        $data['breadcrumbs'][] = [
            'text' => $this->language->get('heading_title'),
            'href' => $this->url->link('customer/lead', 'user_token=' . $this->session->data['user_token'], true)
        ];

        // Filters
        $filter_name       = $this->request->get['filter_name'] ?? '';
        $filter_phone      = $this->request->get['filter_phone'] ?? '';
        $filter_status     = $this->request->get['filter_status'] ?? '';
        $filter_date_added = $this->request->get['filter_date_added'] ?? '';

        $url = '';
        if ($filter_name) $url .= '&filter_name=' . urlencode(html_entity_decode($filter_name, ENT_QUOTES, 'UTF-8'));
        if ($filter_phone) $url .= '&filter_phone=' . urlencode($filter_phone);
        if ($filter_status) $url .= '&filter_status=' . $filter_status;
        if ($filter_date_added) $url .= '&filter_date_added=' . $filter_date_added;

        $page = $this->request->get['page'] ?? 1;
        $limit = 20;

        $filter_data = [
            'filter_name'       => $filter_name,
            'filter_phone'      => $filter_phone,
            'filter_status'     => $filter_status,
            'filter_date_added' => $filter_date_added,
            'start'             => ($page - 1) * $limit,
            'limit'             => $limit
        ];

        $data['leads'] = [];
        $results = $this->model_customer_lead->getLeads($filter_data);

        foreach ($results as $result) {
            $data['leads'][] = [
                'lead_id'      => $result['lead_id'],
                'name'         => $result['name'],
                'phone'        => $result['phone'],
                'project_name' => $result['project_name'],
                'project_type' => $result['project_type'],
                'status'       => $result['status'],
                'customer_id'  => $result['customer_id'],
                'date_added'   => date('d M Y, h:i A', strtotime($result['date_added'])),
                'view'         => $this->url->link('customer/lead.view', 'user_token=' . $this->session->data['user_token'] . '&lead_id=' . $result['lead_id'], true)
            ];
        }

        $lead_total = $this->model_customer_lead->getTotalLeads($filter_data);

        $data['pagination'] = $this->load->controller('common/pagination', [
			'total' => $lead_total,
			'page'  => $page,
			'limit' => $this->config->get('config_pagination_admin'),
			'url'   => $this->url->link('customer/customer.list', 'user_token=' . $this->session->data['user_token'] . $url . '&page={page}', true)
		]);

		$data['results'] = sprintf($this->language->get('text_pagination'), ($lead_total) ? (($page - 1) * $this->config->get('config_pagination_admin')) + 1 : 0, ((($page - 1) * $this->config->get('config_pagination_admin')) > ($lead_total - $this->config->get('config_pagination_admin'))) ? $lead_total : ((($page - 1) * $this->config->get('config_pagination_admin')) + $this->config->get('config_pagination_admin')), $lead_total, ceil($lead_total / $this->config->get('config_pagination_admin')));

        // Filter Values
        $data['filter_name']       = $filter_name;
        $data['filter_phone']      = $filter_phone;
        $data['filter_status']     = $filter_status;
        $data['filter_date_added'] = $filter_date_added;

        $data['statuses'] = [
            'new'       => 'New',
            'contacted' => 'Contacted',
            'converted' => 'Converted',
            'rejected'  => 'Rejected'
        ];

        $data['user_token'] = $this->session->data['user_token'];
        $data['header'] = $this->load->controller('common/header');
        $data['column_left'] = $this->load->controller('common/column_left');
        $data['footer'] = $this->load->controller('common/footer');

        $this->response->setOutput($this->load->view('customer/lead_list', $data));
    }

    public function updateStatus(): void {
        $this->load->language('customer/lead');
        $this->load->model('customer/lead');

        $json = [];
        if (!$this->user->hasPermission('modify', 'customer/lead')) {
            $json['error'] = $this->language->get('error_permission');
        }

        if (!$json && isset($this->request->post['lead_id']) && isset($this->request->post['status'])) {
            $this->model_customer_lead->updateLeadStatus((int)$this->request->post['lead_id'], $this->request->post['status']);
            $json['success'] = $this->language->get('text_status_success');
        } else {
            $json['error'] = 'Invalid request';
        }

        $this->response->addHeader('Content-Type: application/json');
        $this->response->setOutput(json_encode($json));
    }

    public function delete(): void {
        $this->load->language('customer/lead');
        $this->load->model('customer/lead');

        $json = [];
        if (!$this->user->hasPermission('modify', 'customer/lead')) {
            $json['error'] = $this->language->get('error_permission');
        }

        if (!$json && isset($this->request->post['selected'])) {
            foreach ($this->request->post['selected'] as $lead_id) {
                $this->model_customer_lead->deleteLead($lead_id);
            }
            $json['success'] = $this->language->get('text_delete_success');
        } else {
            $json['error'] = 'Invalid request';
        }

        $this->response->addHeader('Content-Type: application/json');
        $this->response->setOutput(json_encode($json));
    }

    public function view(): void {
        $this->load->language('customer/lead');
        $this->document->setTitle($this->language->get('heading_view'));
        $this->load->model('customer/lead');

        $lead_id = $this->request->get['lead_id'] ?? 0;
        $lead_info = $this->model_customer_lead->getLead($lead_id);

        if (!$lead_info) {
            $this->response->redirect($this->url->link('customer/lead', 'user_token=' . $this->session->data['user_token'], true));
        }

        $data['lead'] = $lead_info;
        $data['lead']['date_added'] = date('d M Y, h:i A', strtotime($lead_info['date_added']));
        $data['lead']['converted_at'] = $lead_info['converted_at'] ? date('d M Y, h:i A', strtotime($lead_info['converted_at'])) : null;

        // If converted, get customer details
        if ($lead_info['customer_id']) {
            $this->load->model('customer/customer');
            $customer_info = $this->model_customer_customer->getCustomer($lead_info['customer_id']);
            if ($customer_info) {
                $data['customer_name'] = $customer_info['firstname'] . ' ' . $customer_info['lastname'];
                $data['customer_email'] = $customer_info['email'];
                $data['customer_edit_link'] = $this->url->link('customer/customer.edit', 'user_token=' . $this->session->data['user_token'] . '&customer_id=' . $lead_info['customer_id'], true);
            }
        }

        $data['back'] = $this->url->link('customer/lead', 'user_token=' . $this->session->data['user_token'], true);
        $data['user_token'] = $this->session->data['user_token'];
        $data['header'] = $this->load->controller('common/header');
        $data['column_left'] = $this->load->controller('common/column_left');
        $data['footer'] = $this->load->controller('common/footer');

        $this->response->setOutput($this->load->view('customer/lead_view', $data));
    }
}