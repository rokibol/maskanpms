<?php
namespace Opencart\Catalog\Controller\Information;

class PmsFeatures extends \Opencart\System\Engine\Controller {

    public function index(): void {
        $this->load->language('information/pms_features');

        $this->document->setTitle($this->language->get('heading_title'));
        $this->document->setDescription($this->language->get('meta_description'));

        $data['breadcrumbs'] = [];

        $data['breadcrumbs'][] = [
            'text' => $this->language->get('text_home'),
            'href' => $this->url->link('common/home', 'language=' . $this->config->get('config_language'))
        ];

        $data['breadcrumbs'][] = [
            'text' => $this->language->get('heading_title'),
            'href' => $this->url->link('information/pms_features', 'language=' . $this->config->get('config_language'))
        ];

        // Set active menu
        $data['active_features'] = 'active';

        // Get top menu
        $data['top_menu'] = $this->load->controller('common/pms_top_menu');

        // Features data
        $data['features'] = $this->getFeatures();

        $data['header'] = $this->load->controller('common/header');
        $data['footer'] = $this->load->controller('common/footer');

        $this->response->setOutput($this->load->view('information/pms_features', $data));
    }

    private function getFeatures(): array {
        return [
            'project_management' => [
                'icon' => 'fa-building',
                'title' => 'প্রজেক্ট ম্যানেজমেন্ট',
                'description' => 'সহজেই একাধিক বিল্ডিং প্রজেক্ট তৈরি ও পরিচালনা করুন। একটি কেন্দ্রীয় ড্যাশবোর্ডে প্রজেক্টের সব বিবরণ, স্ট্যাটাস এবং অগ্রগতি ট্র্যাক করুন।',
                'features' => [
                    'মাল্টি-প্রজেক্ট সাপোর্ট',
                    'প্রজেক্ট স্ট্যাটাস ট্র্যাকিং',
                    'কাজের অগ্রগতির শতাংশ',
                    'প্রজেক্ট টাইমলাইন ম্যানেজমেন্ট'
                ]
            ],
            'shareholder_management' => [
                'icon' => 'fa-users',
                'title' => 'শেয়ারহোল্ডার ম্যানেজমেন্ট',
                'description' => 'মালিকানা ট্র্যাকিং, শেয়ার ট্রান্সফার এবং সম্পূর্ণ আর্থিক ইতিহাসসহ সমস্ত শেয়ারহোল্ডারকে দক্ষতার সাথে পরিচালনা করুন।',
                'features' => [
                    'শেয়ারহোল্ডার রেজিস্ট্রেশন',
                    'মালিকানার শতাংশ ট্র্যাকিং',
                    'শেয়ার ট্রান্সফার ইতিহাস',
                    'ক্রেডিট ব্যালেন্স ম্যানেজমেন্ট'
                ]
            ],
            'expense_tracking' => [
                'icon' => 'fa-receipt',
                'title' => 'খরচ ট্র্যাকিং',
                'description' => 'ইনভয়েস ম্যানেজমেন্ট, ক্যাটাগরি সংগঠন এবং ডকুমেন্ট সংযুক্তি সহ সমস্ত প্রজেক্ট খরচ রেকর্ড ও ট্র্যাক করুন।',
                'features' => [
                    'ইনভয়েস ম্যানেজমেন্ট',
                    'ক্যাটাগরি-ভিত্তিক খরচ',
                    'ডকুমেন্ট আপলোড',
                    'সাপ্লায়ার ম্যানেজমেন্ট'
                ]
            ],
            'payment_management' => [
                'icon' => 'fa-credit-card',
                'title' => 'পেমেন্ট ম্যানেজমেন্ট',
                'description' => 'স্বয়ংক্রিয় হিসাব এবং রিয়েল-টাইম ট্র্যাকিংয়ের মাধ্যমে পেমেন্ট কালেকশন এবং বরাদ্দকে সহজ করুন।',
                'features' => [
                    'পেমেন্ট অ্যালোকেশন',
                    'বাল্ক পেমেন্ট প্রসেসিং',
                    'পেমেন্ট ইতিহাস',
                    'ক্রেডিট ব্যালেন্স ট্র্যাকিং'
                ]
            ],
            'billing_system' => [
                'icon' => 'fa-file-invoice',
                'title' => 'বিলিং সিস্টেম',
                'description' => 'ইউটিলিটি, মেইনটেনেন্স এবং পরিষেবার জন্য মাসিক বিল তৈরি করুন এবং শেয়ারহোল্ডারদের মধ্যে স্বয়ংক্রিয়ভাবে বিতরণ করুন।',
                'features' => [
                    'মাসিক বিল জেনারেশন',
                    'ইউটিলিটি বিল ম্যানেজমেন্ট',
                    'সমান বিতরণ',
                    'পেমেন্ট স্ট্যাটাস ট্র্যাকিং'
                ]
            ],
            'apartment_management' => [
                'icon' => 'fa-building',
                'title' => 'অ্যাপার্টমেন্ট ম্যানেজমেন্ট',
                'description' => 'এলাকা, রুম, মেইনটেনেন্স ফি এবং মালিকানা বরাদ্দসহ বিস্তারিত তথ্য দিয়ে সমস্ত অ্যাপার্টমেন্ট পরিচালনা করুন।',
                'features' => [
                    'অ্যাপার্টমেন্ট রেজিস্ট্রেশন',
                    'ইউনিটের বিস্তারিত ম্যানেজমেন্ট',
                    'মেইনটেনেন্স ফি সেটআপ',
                    'মালিকানা বরাদ্দ'
                ]
            ],
            'reporting' => [
                'icon' => 'fa-chart-line',
                'title' => 'রিপোর্ট এবং অ্যানালিটিক্স',
                'description' => 'আপনার সম্পত্তি বিনিয়োগ সম্পর্কে অবগত সিদ্ধান্ত নিতে বিস্তারিত রিপোর্ট এবং অ্যানালিটিক্সে অ্যাক্সেস করুন।',
                'features' => [
                    'আর্থিক রিপোর্ট',
                    'শেয়ারহোল্ডার লেজার',
                    'খরচের সারাংশ',
                    'কালেকশন রিপোর্ট'
                ]
            ],
            'subscription_management' => [
                'icon' => 'fa-chart-simple',
                'title' => 'সাবস্ক্রিপশন ম্যানেজমেন্ট',
                'description' => 'মাসিক এবং বার্ষিক বিকল্পগুলির সাথে নমনীয় সাবস্ক্রিপশন প্ল্যান। সমস্ত বৈশিষ্ট্য অন্বেষণ করতে বিনামূল্যে ট্রায়াল দিয়ে শুরু করুন।',
                'features' => [
                    'বিনামূল্যে ট্রায়াল সময়কাল',
                    'মাসিক এবং বার্ষিক প্ল্যান',
                    'নমনীয় সময়কাল',
                    'সহজ নবায়ন'
                ]
            ]
        ];
    }
}