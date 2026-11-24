<?php
namespace Opencart\Admin\Model\Customer;

class Lead extends \Opencart\System\Engine\Model {

    public function getLeads(array $data = []): array {
        $sql = "SELECT * FROM `" . DB_PREFIX . "lead`";
        $implode = [];

        if (!empty($data['filter_name'])) {
            $implode[] = "name LIKE '%" . $this->db->escape($data['filter_name']) . "%'";
        }
        if (!empty($data['filter_phone'])) {
            $implode[] = "phone LIKE '%" . $this->db->escape($data['filter_phone']) . "%'";
        }
        if (!empty($data['filter_status'])) {
            $implode[] = "status = '" . $this->db->escape($data['filter_status']) . "'";
        }

        if ($implode) {
            $sql .= " WHERE " . implode(" AND ", $implode);
        }

        $sort_data = ['date_added', 'name', 'status'];
        $sort = $data['sort'] ?? 'date_added';
        $order = $data['order'] ?? 'DESC';

        if (in_array($sort, $sort_data)) {
            $sql .= " ORDER BY " . $sort . " " . $order;
        } else {
            $sql .= " ORDER BY date_added DESC";
        }

        if (isset($data['start']) || isset($data['limit'])) {
            if ($data['start'] < 0) $data['start'] = 0;
            if ($data['limit'] < 1) $data['limit'] = 20;
            $sql .= " LIMIT " . (int)$data['start'] . "," . (int)$data['limit'];
        }

        $query = $this->db->query($sql);
        return $query->rows;
    }

    public function getTotalLeads(array $data = []): int {
        $sql = "SELECT COUNT(*) AS total FROM `" . DB_PREFIX . "lead`";
        $implode = [];

        if (!empty($data['filter_name'])) {
            $implode[] = "name LIKE '%" . $this->db->escape($data['filter_name']) . "%'";
        }
        if (!empty($data['filter_phone'])) {
            $implode[] = "phone LIKE '%" . $this->db->escape($data['filter_phone']) . "%'";
        }
        if (!empty($data['filter_status'])) {
            $implode[] = "status = '" . $this->db->escape($data['filter_status']) . "'";
        }

        if ($implode) {
            $sql .= " WHERE " . implode(" AND ", $implode);
        }

        $query = $this->db->query($sql);
        return (int)$query->row['total'];
    }

    public function getLead(int $lead_id): array {
        $query = $this->db->query("SELECT * FROM `" . DB_PREFIX . "lead` WHERE lead_id = '" . (int)$lead_id . "'");
        return $query->row;
    }

    public function updateLeadStatus(int $lead_id, string $status): void {
        $this->db->query("UPDATE `" . DB_PREFIX . "lead` SET status = '" . $this->db->escape($status) . "', date_modified = NOW() WHERE lead_id = '" . (int)$lead_id . "'");
    }

    public function deleteLead(int $lead_id): void {
        $this->db->query("DELETE FROM `" . DB_PREFIX . "lead` WHERE lead_id = '" . (int)$lead_id . "'");
    }
}