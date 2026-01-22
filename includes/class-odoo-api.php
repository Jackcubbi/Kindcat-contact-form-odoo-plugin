<?php

/**
 * Odoo API Handler Class
 * Handles all communication with Odoo 17 using manual XML-RPC
 */

if (!defined('ABSPATH')) {
  exit;
}

class Odoo_API
{

  private $url;
  private $database;
  private $username;
  private $api_key;
  private $uid;

  public function __construct()
  {
    $this->url = get_option('odoo_url');
    $this->database = get_option('odoo_db');
    $this->username = get_option('odoo_username');
    $this->api_key = get_option('odoo_api_key');
  }

  /**
   * Authenticate with Odoo using XML-RPC
   */
  private function authenticate()
  {
    if ($this->uid !== null && $this->uid > 0) {
      return true;
    }

    $endpoint = trailingslashit($this->url) . 'xmlrpc/2/common';

    // Build XML-RPC request
    $xml_request = '<?xml version="1.0"?>
<methodCall>
  <methodName>authenticate</methodName>
  <params>
    <param><value><string>' . htmlspecialchars($this->database) . '</string></value></param>
    <param><value><string>' . htmlspecialchars($this->username) . '</string></value></param>
    <param><value><string>' . htmlspecialchars($this->api_key) . '</string></value></param>
    <param><value><struct></struct></value></param>
  </params>
</methodCall>';

    $response = wp_remote_post($endpoint, array(
      'headers' => array('Content-Type' => 'text/xml'),
      'body' => $xml_request,
      'timeout' => 30,
    ));

    if (is_wp_error($response)) {
      return false;
    }

    $result = $this->parse_xmlrpc_response(wp_remote_retrieve_body($response));

    if (is_int($result) && $result > 0) {
      $this->uid = $result;
      return true;
    }

    return false;
  }

  /**
   * Parse simple XML-RPC response
   */
  private function parse_xmlrpc_response($xml)
  {
    // Check for fault
    if (strpos($xml, '<fault>') !== false) {
      preg_match('/<name>faultString<\/name>\s*<value><string>(.*?)<\/string><\/value>/s', $xml, $matches);
      if (isset($matches[1])) {
        return array('faultString' => html_entity_decode($matches[1]));
      }
      return array('faultString' => 'Unknown error');
    }

    // Parse integer response
    if (preg_match('/<value><int>(.*?)<\/int><\/value>/', $xml, $matches)) {
      return intval($matches[1]);
    }
    if (preg_match('/<value><i4>(.*?)<\/i4><\/value>/', $xml, $matches)) {
      return intval($matches[1]);
    }

    // Parse boolean response
    if (preg_match('/<value><boolean>(.*?)<\/boolean><\/value>/', $xml, $matches)) {
      return (bool)intval($matches[1]);
    }

    return false;
  }

  /**
   * Make XML-RPC request to Odoo
   */
  private function make_request($model, $method, $args = array(), $kwargs = array())
  {
    $endpoint = trailingslashit($this->url) . 'xmlrpc/2/object';

    // Build XML-RPC request
    $xml_request = '<?xml version="1.0"?>
<methodCall>
  <methodName>execute_kw</methodName>
  <params>
    <param><value><string>' . htmlspecialchars($this->database) . '</string></value></param>
    <param><value><int>' . $this->uid . '</int></value></param>
    <param><value><string>' . htmlspecialchars($this->api_key) . '</string></value></param>
    <param><value><string>' . htmlspecialchars($model) . '</string></value></param>
    <param><value><string>' . htmlspecialchars($method) . '</string></value></param>
    <param><value><array><data>' . $this->build_xmlrpc_array($args) . '</data></array></value></param>
    <param><value><struct>' . $this->build_xmlrpc_struct($kwargs) . '</struct></value></param>
  </params>
</methodCall>';

    $response = wp_remote_post($endpoint, array(
      'headers' => array('Content-Type' => 'text/xml'),
      'body' => $xml_request,
      'timeout' => 30,
    ));

    if (is_wp_error($response)) {
      error_log('Odoo API request failed: ' . $response->get_error_message());
      return false;
    }

    $result = $this->parse_xmlrpc_complex_response(wp_remote_retrieve_body($response));

    if (is_array($result) && isset($result['faultString'])) {
      error_log('Odoo API error: ' . $result['faultString']);
      return false;
    }

    return $result;
  }

  /**
   * Build XML-RPC array
   */
  private function build_xmlrpc_array($array)
  {
    $xml = '';
    foreach ($array as $value) {
      if (is_array($value)) {
        if ($this->is_assoc($value)) {
          $xml .= '<value><struct>' . $this->build_xmlrpc_struct($value) . '</struct></value>';
        } else {
          $xml .= '<value><array><data>' . $this->build_xmlrpc_array($value) . '</data></array></value>';
        }
      } elseif (is_int($value)) {
        $xml .= '<value><int>' . $value . '</int></value>';
      } elseif (is_bool($value)) {
        $xml .= '<value><boolean>' . ($value ? '1' : '0') . '</boolean></value>';
      } else {
        $xml .= '<value><string>' . htmlspecialchars($value) . '</string></value>';
      }
    }
    return $xml;
  }

  /**
   * Build XML-RPC struct
   */
  private function build_xmlrpc_struct($array)
  {
    $xml = '';
    foreach ($array as $key => $value) {
      $xml .= '<member><name>' . htmlspecialchars($key) . '</name>';
      if (is_array($value)) {
        if ($this->is_assoc($value)) {
          $xml .= '<value><struct>' . $this->build_xmlrpc_struct($value) . '</struct></value>';
        } else {
          $xml .= '<value><array><data>' . $this->build_xmlrpc_array($value) . '</data></array></value>';
        }
      } elseif (is_int($value)) {
        $xml .= '<value><int>' . $value . '</int></value>';
      } elseif (is_bool($value)) {
        $xml .= '<value><boolean>' . ($value ? '1' : '0') . '</boolean></value>';
      } else {
        $xml .= '<value><string>' . htmlspecialchars($value) . '</string></value>';
      }
      $xml .= '</member>';
    }
    return $xml;
  }

  /**
   * Check if array is associative
   */
  private function is_assoc($array)
  {
    if (array() === $array) return false;
    return array_keys($array) !== range(0, count($array) - 1);
  }

  /**
   * Parse complex XML-RPC response
   */
  private function parse_xmlrpc_complex_response($xml)
  {
    // Check for fault
    if (strpos($xml, '<fault>') !== false) {
      preg_match('/<name>faultString<\/name>\s*<value><string>(.*?)<\/string><\/value>/s', $xml, $matches);
      if (isset($matches[1])) {
        return array('faultString' => html_entity_decode($matches[1]));
      }
      return array('faultString' => 'Unknown error');
    }

    // Parse integer response (for create operations)
    if (preg_match('/<methodResponse>.*?<value><int>(.*?)<\/int><\/value>/s', $xml, $matches)) {
      return intval($matches[1]);
    }
    if (preg_match('/<methodResponse>.*?<value><i4>(.*?)<\/i4><\/value>/s', $xml, $matches)) {
      return intval($matches[1]);
    }

    // Parse boolean response
    if (preg_match('/<value><boolean>(.*?)<\/boolean><\/value>/', $xml, $matches)) {
      return (bool)intval($matches[1]);
    }

    // Parse array of integers (for search operations)
    if (preg_match_all('/<array>.*?<int>(.*?)<\/int>/s', $xml, $matches)) {
      if (!empty($matches[1])) {
        $result = array_map('intval', $matches[1]);
        return $result;
      }
    }

    // Parse struct array (for search_read operations)
    if (preg_match('/<array><data>(.*?)<\/data><\/array>/s', $xml, $array_match)) {
      preg_match_all('/<struct>(.*?)<\/struct>/s', $array_match[1], $struct_matches);
      if (!empty($struct_matches[1])) {
        $results = array();
        foreach ($struct_matches[1] as $struct_xml) {
          $struct = array();
          preg_match_all('/<member>.*?<name>(.*?)<\/name>.*?<value>.*?<(int|string|i4)>(.*?)<\/(int|string|i4)>.*?<\/value>.*?<\/member>/s', $struct_xml, $member_matches, PREG_SET_ORDER);
          foreach ($member_matches as $member) {
            $key = $member[1];
            $value = $member[3];
            $struct[$key] = ($member[2] === 'int' || $member[2] === 'i4') ? intval($value) : html_entity_decode($value);
          }
          $results[] = $struct;
        }
        return $results;
      }
    }

    return false;
  }

  /**
   * Create a lead in Odoo CRM
   */
  public function create_lead($data)
  {
    if (!$this->authenticate()) {
      return array('success' => false, 'message' => 'Authentication failed');
    }

    // Prepare lead data
    $lead_data = array(
      'name' => sanitize_text_field($data['subject'] ?? 'New Contact Form Submission'),
      'contact_name' => sanitize_text_field($data['name']),
      'email_from' => sanitize_email($data['email']),
      'phone' => sanitize_text_field($data['phone'] ?? ''),
      'description' => sanitize_textarea_field($data['message']),
      'type' => 'lead',
      'priority' => '1',
    );

    // Add team if configured
    $team_id = get_option('odoo_team_id');
    if (!empty($team_id)) {
      $lead_data['team_id'] = intval($team_id);
    }

    // Get or create UTM source
    $source_result = $this->make_request(
      'utm.source',
      'search_read',
      array(array(array('name', '=', 'Website Contact Form'))),
      array('fields' => array('id'))
    );

    if ($source_result && is_array($source_result) && isset($source_result[0]['id'])) {
      $lead_data['source_id'] = $source_result[0]['id'];
    } elseif (!$source_result || empty($source_result)) {
      // Create source if it doesn't exist
      $source_id = $this->make_request('utm.source', 'create', array(array('name' => 'Website Contact Form')));
      if ($source_id && is_int($source_id)) {
        $lead_data['source_id'] = $source_id;
      }
    }

    // Create the lead
    $result = $this->make_request('crm.lead', 'create', array(array($lead_data)));

    if ($result && is_int($result)) {
      return array(
        'success' => true,
        'lead_id' => $result,
        'message' => 'Lead created successfully'
      );
    }

    $error_msg = is_array($result) && isset($result['faultString']) ? $result['faultString'] : 'Unknown error';
    return array(
      'success' => false,
      'message' => $error_msg
    );
  }

  /**
   * Send email via Odoo outgoing mail server
   */
  public function send_email($to, $subject, $message, $lead_id = null)
  {
    if (!$this->authenticate()) {
      return false;
    }

    // Ensure proper HTML formatting
    $formatted_message = $message;

    // Convert <br> and <br/> to proper line breaks
    $formatted_message = preg_replace('/<br\s*\/?>/i', '<br />', $formatted_message);

    // Convert paragraphs if using wp_editor format
    $formatted_message = wpautop($formatted_message, false);

    // Wrap in proper HTML email structure
    if (stripos($formatted_message, '<html') === false) {
      $formatted_message = '<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
</head>
<body style="font-family: Arial, sans-serif; font-size: 14px; line-height: 1.6; color: #333; margin: 0; padding: 20px;">
<div style="max-width: 600px; margin: 0 auto;">
' . $formatted_message . '
</div>
</body>
</html>';
    }

    // Create email message
    $email_data = array(
      'email_to' => $to,
      'subject' => $subject,
      'body_html' => $formatted_message,
      'state' => 'outgoing',
      'auto_delete' => false,
    );

    if ($lead_id) {
      $email_data['res_id'] = $lead_id;
      $email_data['model'] = 'crm.lead';
    }

    $result = $this->make_request('mail.mail', 'create', array(array($email_data)));

    if (is_array($result) && isset($result['faultString'])) {
      return false;
    }

    if ($result && is_int($result)) {
      // Trigger send (ignore return value as it may return None)
      $this->make_request('mail.mail', 'send', array(array($result)));
      return true;
    }

    return false;
  }

  /**
   * Test connection to Odoo
   */
  public function test_connection()
  {
    if (empty($this->url) || empty($this->database) || empty($this->username) || empty($this->api_key)) {
      return array(
        'success' => false,
        'message' => 'Missing required credentials'
      );
    }

    // Reset UID to force fresh authentication
    $this->uid = null;

    if ($this->authenticate()) {
      // Try a simple API call to verify full access
      $test_result = $this->make_request(
        'res.partner',
        'search',
        array(array(), 0, 1), // empty domain, offset 0, limit 1
        array()
      );

      if ($test_result !== false) {
        return array(
          'success' => true,
          'message' => 'Successfully connected to Odoo! UID: ' . $this->uid
        );
      } else {
        return array(
          'success' => false,
          'message' => 'Authentication succeeded but API access failed. Check user permissions.'
        );
      }
    }

    return array(
      'success' => false,
      'message' => 'Failed to connect to Odoo. Please check your credentials.'
    );
  }
}
