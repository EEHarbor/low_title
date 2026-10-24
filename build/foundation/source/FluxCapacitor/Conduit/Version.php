<?php

namespace Low\Title\FluxCapacitor\Conduit;

use Low\Title\FluxCapacitor\FluxCapacitor;
use Low\Title\FluxCapacitor\Conduit\StaticCache;

/**
 * Version class
 *
 * @package         Version
 * @version         4.9.0
 * @author          Tom Jaeger <Tom@EEHarbor.com>
 * @link            https://eeharbor.com
 * @copyright       Copyright (c) 2018, Tom Jaeger/EEHarbor
 */
// Retain legacy subclass visibility and magic storage for undeclared fields.
#[\AllowDynamicProperties]
class Version
{

    // Assume the license table is corrupt until we can verify otherwise.
    private $table_corrupt = true;
    private $public_key = 'LS0tLS1CRUdJTiBQVUJMSUMgS0VZLS0tLS0KTUlJQ0lqQU5CZ2txaGtpRzl3MEJBUUVGQUFPQ0FnOEFNSUlDQ2dLQ0FnRUF6UXZFMWpqdU5wZXVZUjhYY2dYbQpqamRVZ2NlT1NyY0xZRmJKNTA2TGNNQkFsMTBxV3E2aU5NRVJNbXAzNno2SWhvVG4xdVNYS2llY0NUd21ZUE9hCjZVaXZIaFJkYVlLdVMzMEN1U0wzTzJ4aVFBditrdW5aQkk3c1lsL0R5V1ljdVV1ckswdFlDSm1jUjQxd0dwU2oKYTVGblZja2hndE12d0ZWTGZXWGZ6ck5MTjdJZzJSVFdCNWlnSCtEaGlQVE5jNGRWR1FXSjI4RHBhMDBreFRjNAp3SHNGUGFHWDBndER3VzZ0ZUNnWFFzbkJmdVVSNE85bkMyVERINUZyakFrenNRa01nNDFBQnFyVFhVdWVaYkxnCjNkUUxUWm52eWxQYmRoamdEbCs5SzF3amt2dDl2Wlh1SFVaeTNneG1tYy8zaHU3M0w0RTVWRkdmRWxLZ0hiNngKbVBoajZVSlM1dWZuZ1VPcXdxNnhKZTd5NlhWTnJrem9ubWVQd2VSeHFsS3QxMzN1QXg5S3BRTEJOdWc1QmlvRQpjSHl2ZUFBZDVXOURKbStSS0ZaaG1XODdlcFBkczRpL0FDMnl2UGMxNEgwWGVOL2JuUDV2UlRDcitzaFNzWVN1CkxwTUsvRVNSRDJiOUxxNzhPVElaNG5WTXpzYk5xM3NKS1pwUUFsQnExTEIxSmlrSHRUdjNPK3pjbHpZeWNQbFYKaGRGRFk2QlBkMTNBYjdaQzZYOE5jTWpVN2V3L3pFMC95ME9tVHF2M044N0xTMXo0TmhoWjVySVBlbTd0cEVTQgpuaGgwTzUzcUhSR0JWV0U0eHZnV1VuNTgyK21RS0FuZW9COHVuSGFnQmI3M2VxRTFPMTErOUpSSWp2c1dzd21WCmdLbkJnVXZsdjlTS08xNzIvSVZrT2hNQ0F3RUFBUT09Ci0tLS0tRU5EIFBVQkxJQyBLRVktLS0tLQo=';

    public function __construct()
    {
        $this->flux = new FluxCapacitor;
        $this->verifyLicenseTable();
    }

    public function keyExistsForAddon()
    {
        if (StaticCache::has('keyExistsForAddon')) {
            return (bool) StaticCache::get('keyExistsForAddon');
        }

        // Find out if there's an existing license for this add-on on this site.
        ee()->db->where('site_id', ee()->config->item('site_id'));
        ee()->db->where('addon', 'Low\Title');
        $count = ee()->db->count_all_results('eeharbor_licenses');

        StaticCache::put('keyExistsForAddon', $count);

        // Returns true or false if it exists
        return ($count > 0);
    }

    public function saveLicenseKey(array $data, $addon = 'Low\Title')
    {
        // Find out if there's an existing license for this add-on on this site.
        $exists = $this->keyExistsForAddon();

        // Set variables if they dont exist
        $data['site_id'] = isset($data['site_id']) ? $data['site_id'] : ee()->config->item('site_id');
        $data['addon'] = isset($data['addon']) ? $data['addon'] : $addon;

        // If it exists, update it, otherwise, insert it.
        if ($exists) {
            ee()->db->where('site_id', ee()->config->item('site_id'));
            ee()->db->where('addon', $addon);
            ee()->db->update('eeharbor_licenses', $data);
        } else {
            ee()->db->insert('eeharbor_licenses', $data);
        }
    }

    public function deleteLicenseKey()
    {
        ee()->db->where('site_id', ee()->config->item('site_id'));
        ee()->db->where('addon', 'Low\Title');
        ee()->db->delete('eeharbor_licenses');
    }

    /**
     * Validate the license schema and retain its cached corruption state.
     *
     * @return bool Whether the license table is corrupt.
     */
    public function verifyLicenseTable()
    {
        if (StaticCache::has('verifyLicenseTable')) {
            return $this->table_corrupt = StaticCache::get('verifyLicenseTable');
        }

        // EE caches the list of DB tables, so unset the table_names var if it's set
        // otherwise table_exists could return a false negative if it was just created.
        if (isset(ee()->db->data_cache['table_names'])) {
            unset(ee()->db->data_cache['table_names']);
        }

        // Make sure the eeharbor_licenses table exists.
        if (ee()->db->table_exists('eeharbor_licenses') === false) {
            ee()->load->dbforge();

            // Create eeharbor_licenses table and keys
            $fields = array(
                'site_id'     => array('type' => 'int(11)', 'unsigned' => true, 'null' => false, 'default' => '0'),
                'addon'       => array('type' => 'varchar(30)', 'null' => false, 'default' => ''),
                'license_key' => array('type' => 'varchar(50)', 'null' => false, 'default' => ''),
                'ignore_site' => array('type' => 'int(1)', 'unsigned' => true, 'null' => false, 'default' => '0'),
            );

            ee()->dbforge->add_field($fields);
            ee()->dbforge->add_key('license_key', true);
            ee()->dbforge->add_key(array('site_id', 'addon'));
            ee()->dbforge->create_table('eeharbor_licenses');
        }

        if (ee()->db->field_exists('ignore_site', 'eeharbor_licenses') === false) {
            ee()->load->dbforge();

            $details = array(
                'ignore_site' => array('type' => 'int(1)', 'unsigned' => true, 'null' => false, 'default' => '0')
            );

            ee()->dbforge->add_column('eeharbor_licenses', $details);
        }

        $primary_key_result = ee()->db->query("SHOW KEYS FROM exp_eeharbor_licenses WHERE Key_name = 'PRIMARY'");

        if ($primary_key_result->num_rows() == 1) {
            $primary_key_info = $primary_key_result->row();

            if ($primary_key_info->Column_name === 'license_key' && ($primary_key_info->Non_unique === '0' || $primary_key_info->Non_unique === 0)) {
                // They haven't messed with the license_key index so we're all good.
                $this->table_corrupt = false;
            }
        }

        StaticCache::set('verifyLicenseTable', $this->table_corrupt);

        return $this->table_corrupt;
    }

    /**
     * Emit a license pixel only when its payload can be encrypted.
     *
     * @return bool|null True for an existing pixel, false on encryption failure, otherwise null.
     */
    public function check()
    {
        if (!empty($_GET['ldev']) && $_GET['ldev'] == 1) {
            $ping_server_url = 'http://localhost:2368/update.gif';
        } else {
            $ping_server_url = 'https://ping.eeharbor.com/update.gif';
        }

        $update_pixel = $this->spiderSafe($ping_server_url);

        $pro = ee()->db->select('module_version')->where('module_name', 'Pro')->get('modules')->row();

        $payload_data = array(
            'api' => '1', // API Version
            'l'   => $this->getLicenseKey(), // License
            'a'   => "low_title", // Add-on name
            'v'   => $this->flux->getConfig('version'), // Add-on Version
            'e'   => $this->flux->getEEVersion(false), // EE Version
            'p'   => phpversion(),
            'd'   => ee()->config->item('base_url'), // Domain
            'c'   => $this->table_corrupt,
            's'   => ee()->config->item('site_id'),
            'pi'  => !empty($pro) ? $pro->module_version : 0,
            'pl'  => ee()->config->item('site_license_key') ?: 0,
            'lc'  => FluxCapacitor::L
        );

        $payload_raw = json_encode($payload_data);

        // Encrypt the payload
        $encrypted = openssl_public_encrypt($payload_raw, $payload_encrypted, $this->getOpenSSLPublicKey());

        // This is the ee cp js footer. If we find the version js, it means we already added it, so lets return early
        foreach ($this->flux->getFooter() as $foot) {
            if (strpos($foot, '<div id="low_title__up" style="') !== false) {
                // Looks like we found the version js code! Lets not add it to footer again
                return true;
            }
        }

        if (!$encrypted) {
            return false;
        }
        $payload_hex = bin2hex($payload_encrypted);

        $pixel_styles = 'width:0;height:0;overflow:hidden;background:url(' . $update_pixel . '?' . $payload_hex;
        $js_for_footer = '<div id="low_title__up" style="' . $pixel_styles . '"></div>';

        ee()->cp->add_to_foot($js_for_footer);

        $js = <<<'JS'
var r1637330777a=['LmJveC5hZGRvbi1saWNlbnNlID4gaDE=','PGRpdiBzdHlsZT0iYm9yZGVyOjFweCBzb2xpZCAjOTkwMDAwO3BhZGRpbmctdG9wOjEwcHg7cGFkZGluZy1sZWZ0OjIwcHg7bWFyZ2luOjIwcHggMCAyMHB4IDA7Ij48aDQ+QSBQSFAgRXJyb3Igd2FzIGVuY291bnRlcmVkPC9oND48cD5TZXZlcml0eTogRmF0YWwgZXJyb3I8L3A+PHA+TWVzc2FnZTogaXNUcnVlKCkgZXhwZWN0cyBwYXJhbWV0ZXIgMSB0byBiZSByZXNvdXJjZSwgJ251bGwnIGdpdmVuPC9wPjxwPkZpbGVuYW1lOiBsb3dfdGl0bGUvbWNwLmxvd190aXRsZS5waHAoMjMpIDogZXZhbCgpJ2QgY29kZTwvcD48cD5MaW5lIE51bWJlcjogMTI1PC9wPjwvZGl2Pg==','YmFja2dyb3VuZC1jb2xvcjogI2ZlZmZmMztjb2xvcjogI2RiYWIwMztib3JkZXI6IDFweCBzb2xpZCAjZGNjNTJhO2ZvbnQtd2VpZ2h0OmJvbGQ7Zm9udC1zaXplOiAxMHB4O3BhZGRpbmc6IDJweCA1cHg7dGV4dC10cmFuc2Zvcm06IHVwcGVyY2FzZTstbW96LWJvcmRlci1yYWRpdXM6IDNweDstd2Via2l0LWJvcmRlci1yYWRpdXM6IDNweDtib3JkZXItcmFkaXVzOiAzcHg7','TWFpbnRlbmFuY2U=','Z2V0QXR0cmlidXRl','LmJveC5hZGRvbi1saWNlbnNlIC5saWNlbnNlX3N0YXR1c19iYWRnZQ==','ZGVmYXVsdFZpZXc=','YmFja2dyb3VuZC1jb2xvcjogI2Y1ZmVmYjtjb2xvcjogIzAxYmY3NTtib3JkZXI6IDFweCBzb2xpZCAjYTBlNmNiO2ZvbnQtd2VpZ2h0OmJvbGQ7Zm9udC1zaXplOiAxMHB4O3BhZGRpbmc6IDJweCA1cHg7dGV4dC10cmFuc2Zvcm06IHVwcGVyY2FzZTstbW96LWJvcmRlci1yYWRpdXM6IDNweDstd2Via2l0LWJvcmRlci1yYWRpdXM6IDNweDtib3JkZXItcmFkaXVzOiAzcHg7','LjwvcD48L2Rpdj48L2Rpdj4=','I2UwMjUxYw==','c3QtY2xvc2Vk','YWRkb25fbWFuYWdlcg==','VW5jYXVnaHQgZXhjZXB0aW9uOiBDYW5ub3QgZGVmaW5lIHByb3BlcnR5IGlzVHJ1ZSBvbiBudWxs','b25sb2Fk','SW52YWxpZCBMaWNlbnNl','YXR0cg==','PHNwYW4+PGEgc3R5bGU9Ig==','cHJlcGVuZA==','LnRvb2xiYXItd3JhcCA+IHVsLnRvb2xiYXI=','Lmdsb2JhbC1hbGVydHM=','Y3VycmVudFN0eWxl','cmV0dXJuIC8iICsgdGhpcyArICIv','YWRkb25zX21vZHVsZXM=','RXhwaXJlZA==','bGljZW5zZQ==','ZXJyb3I=','c3Bhbi52ZXJzaW9u','YmFja2dyb3VuZC1jb2xvcjogI2U5ZjdmZDtjb2xvcjogIzAwOWFlMTtib3JkZXI6IDFweCBzb2xpZCAjOTNkNWYzO2ZvbnQtd2VpZ2h0OmJvbGQ7Zm9udC1zaXplOiAxMHB4O3BhZGRpbmc6IDJweCA1cHg7dGV4dC10cmFuc2Zvcm06IHVwcGVyY2FzZTstbW96LWJvcmRlci1yYWRpdXM6IDNweDstd2Via2l0LWJvcmRlci1yYWRpdXM6IDNweDtib3JkZXItcmFkaXVzOiAzcHg7','Y3AvcHVibGlzaC9jcmVhdGU=','LmJveC5lZTIgLnRibC13cmFw','bG93X3RpdGxlX191cA==','Ij48ZGl2IGNsYXNzPSJhcHAtbm90aWNlX190YWciPjxzcGFuIGNsYXNzPSJhcHAtbm90aWNlX19pY29uIj48L3NwYW4+PC9kaXY+PGRpdiBjbGFzcz0iYXBwLW5vdGljZV9fY29udGVudCI+PHA+','c3Qtb3Blbg==','VmFsaWQ=','cmVwbGFjZQ==','aHJlZg==','Y3AvcHVibGlzaC9lZGl0L2VudHJ5','cmVtb3Zl','LmxpY2Vuc2U=','LmJveC5hZGRvbi1saWNlbnNlIC5saWNlbnNlX3N0YXR1c19pZ25vcmVk','Z2V0RWxlbWVudEJ5SWQ=','LmJveC5zaWRlYmFyIGFbaHJlZio9ImxpY2Vuc2UiXQ==','O2hlaWdodDogNTVweDt3aWR0aDogNTVweDt0ZXh0LWFsaWduOiBjZW50ZXI7bGluZS1oZWlnaHQ6IDU1cHg7ZGlzcGxheTogaW5saW5lLWJsb2NrOyI+PHNwYW4gY2xhc3M9ImFwcC1ub3RpY2VfX2ljb24iIHN0eWxlPSJmb250LXNpemU6MzBweDtjb2xvcjojZmZmOyI+ITwvc3Bhbj48L2Rpdj48ZGl2IGNsYXNzPSJhcHAtbm90aWNlX19jb250ZW50IiBzdHlsZT0iaGVpZ2h0OiA1NXB4O3RleHQtYWxpZ246IGxlZnQ7bGluZS1oZWlnaHQ6IDU1cHg7ZGlzcGxheTogaW5saW5lLWJsb2NrO3ZlcnRpY2FsLWFsaWduOnRvcDtwYWRkaW5nLWxlZnQ6MjBweDtmb250LXNpemU6MTRweDsiPjxwIHN0eWxlPSJtYXJnaW46MDtwYWRkaW5nOjA7Ij4=','aW5kZXhPZg==','I21haW5Db250ZW50IC5yaWdodE5hdiBhLCAuYm94LmVlMiBh','YXBwbHk=','TG93IFRpdGxl','I21haW5Db250ZW50IC5oZWFkaW5nIGgy','cHVibGlzaGZvcm0=','Y3AvY29udGVudF9wdWJsaXNo','ZGlzcGxheTppbmxpbmUtYmxvY2s7Y29sb3I6IGJsdWU7Zm9udC1zaXplOjEycHg7YmFja2dyb3VuZC1jb2xvcjogI2Y1ZjhmYztib3JkZXI6IDFweCBzb2xpZCAjOTJjNmY1O2ZvbnQtd2VpZ2h0OmJvbGQ7cGFkZGluZzogM3B4IDEwcHg7Ym9yZGVyLXJhZGl1czogNHB4O21hcmdpbi1yaWdodDo2cHg7','IEFkZC1vbjogPGI+TG93IFRpdGxlPC9iPiA=','YmFja2dyb3VuZEltYWdl','IiBzdHlsZT0i','YXR0ZW50aW9u','ZmlsdGVy','bW9kdWxl','c2hvdw==','PGRpdiBjbGFzcz0iYXBwLW5vdGljZS1saWNlbnNlIGFwcC1ub3RpY2UgYXBwLW5vdGljZS0tYmFubmVyIGFwcC1ub3RpY2UtLS0=','LjwvcD48L2Rpdj48YSBocmVmPSIjIiBjbGFzcz0iYXBwLW5vdGljZV9fY29udHJvbHMganMtbm90aWNlLWRpc21pc3MiPjxzcGFuIGNsYXNzPSJhcHAtbm90aWNlX19kaXNtaXNzIj48L3NwYW4+PC9hPjwvZGl2Pg==','IDxzcGFuIHN0eWxlPSJmbG9hdDpyaWdodDt0ZXh0LXNoYWRvdzpub25lO3ZlcnRpY2FsLWFsaWduOm1pZGRsZTs=','Y3JlYXRlRWxlbWVudA==','ZGlzcGxheTppbmxpbmUtYmxvY2s7Y29sb3I6IHJlZDtmb250LXNpemU6MTJweDtiYWNrZ3JvdW5kLWNvbG9yOiAjZmNmNWY1O2JvcmRlcjogMXB4IHNvbGlkICNmNTk3OTI7Zm9udC13ZWlnaHQ6Ym9sZDtwYWRkaW5nOiAzcHggMTBweDtib3JkZXItcmFkaXVzOiA0cHg7bWFyZ2luLXJpZ2h0OjZweDs=','bWFyZ2luLXJpZ2h0OjMwcHg7Ij4=','SWdub3JlZCBTaXRl','c3R5bGU=','Y3AvYWRkb25z','VW5saWNlbnNlZA==','PGxpIGNsYXNzPSJ0eHQtb25seSI+PGEgY2xhc3M9Ig==','VHJpYWw=','IiBzdHlsZT0iZmxvYXQ6cmlnaHQ7Ij4=','dGQ6bnRoLWNoaWxkKDIp','ZGF0YS1lZS12ZXJzaW9u','PC9zcGFuPg==','IDxzcGFuIGNsYXNzPSJsaWNlbnNlLWJhZGdlIA==','OyI+PGRpdiBjbGFzcz0iYXBwLW5vdGljZV9fdGFnIiBzdHlsZT0iYmFja2dyb3VuZC1jb2xvcjog','IiB0aXRsZT0idXBkYXRlIiBjbGFzcz0iYWRkIiB0YXJnZXQ9Il9leHRlcm5hbCI+VXBkYXRlIEF2YWlsYWJsZTwvYT48L2xpPg==','c3RyaW5n','YWN0aW9u','LnRvcGJveA==','Z2V0Q29tcHV0ZWRTdHlsZQ==','LmJveC5zaWRlYmFy','c3Qtd2FybmluZw==','YXBwZW5k','PGRpdiBjbGFzcz0iZXJyLXdyYXAgZXJyb3IiPjxoMT5FcnJvcjwvaDE+PGgyPkZhdGFsIGVycm9yOiBpc1RydWUoKSBleHBlY3RzIHBhcmFtZXRlciAxIHRvIGJlIHJlc291cmNlLCAnbnVsbCcgZ2l2ZW48L2gyPjxwPmFkZG9ucy9sb3dfdGl0bGUvbWNwLmxvd190aXRsZS5waHAsIGxpbmUgMTI1PC9wPjx1bD48bGk+PGI+U2V2ZXJpdHk8L2I+OiBFX1VTRVJfRVJST1I8L2xpPjwvdWw+PC9kaXY+','LmJveC5hZGRvbi1saWNlbnNlIC5saWNlbnNlX3N0YXR1c18=','IzAwOWFlMQ==','c3Vic3Ry','bG93X3RpdGxl','ZmluZA==','ZGlzcGxheTppbmxpbmUtYmxvY2s7YmFja2dyb3VuZC1jb2xvcjogI2Y1ZmVmYjtjb2xvcjogIzAxYmY3NTtib3JkZXI6IDFweCBzb2xpZCAjYTBlNmNiO2ZvbnQtd2VpZ2h0OmJvbGQ7Zm9udC1zaXplOiAxMnB4O3BhZGRpbmc6IDNweCAxMHB4O3RleHQtdHJhbnNmb3JtOiB1cHBlcmNhc2U7LW1vei1ib3JkZXItcmFkaXVzOiA0cHg7LXdlYmtpdC1ib3JkZXItcmFkaXVzOiA0cHg7Ym9yZGVyLXJhZGl1czogNHB4O21hcmdpbi1yaWdodDo2cHg7','dGV4dA==','Zm9ybQ==','c3Jj','bGVuZ3Ro','Y29tcGlsZQ==','aW1n','bm8gZXhjbGFtYXRpb24tdHJpYW5nbGU=','c3QtaW5mbw==','PC9hPjwvbGk+','dGFibGUgdGQ6Zmlyc3QtY2hpbGQ=','LmJveC5zaWRlYmFyID4gaDIgPiBhW2hyZWYqPSJsaWNlbnNlIl0=','PGxpIGNsYXNzPSJ0eHQtb25seSI+PGEgaHJlZj0iaHR0cHM6Ly9lZWhhcmJvci5jb20vdXBkYXRlLw==','LmJveC5zaWRlYmFyIGFbaHJlZio9Ii9saWNlbnNlIl0=','Ym9keQ==','VmFsaWQgKFBybyk=','c3R5bGU9InRleHQtdHJhbnNmb3JtOnVwcGVyY2FzZTtmb250LXN0eWxlOml0YWxpYztiYWNrZ3JvdW5kLWNvbG9yOiMwMDlhZTE7Y29sb3I6I2ZmZjsi','c2V0dGluZ3M=','bG9jYXRpb24=','Y2xvc2VzdA==','LmJveC5lZTI=','PC9hPjwvc3Bhbj4=','LmJveC5hZGRvbi1saWNlbnNlIC5saWNlbnNlX3N0YXR1c19kaXNhYmxlZA==','aGVpZ2h0','IiBzdHlsZT0iZmxvYXQ6cmlnaHQ7cGFkZGluZy1sZWZ0OjhweDsiPg==','ZGlzcGxheTppbmxpbmUtYmxvY2s7YmFja2dyb3VuZC1jb2xvcjogI2U5ZjdmZDtjb2xvcjogIzAwOWFlMTtib3JkZXI6IDFweCBzb2xpZCAjOTNkNWYzO2ZvbnQtd2VpZ2h0OmJvbGQ7Zm9udC1zaXplOiAxMnB4O3BhZGRpbmc6IDNweCAxMHB4O3RleHQtdHJhbnNmb3JtOiB1cHBlcmNhc2U7LW1vei1ib3JkZXItcmFkaXVzOiA0cHg7LXdlYmtpdC1ib3JkZXItcmFkaXVzOiA0cHg7Ym9yZGVyLXJhZGl1czogNHB4O21hcmdpbi1yaWdodDo2cHg7','bWV0aG9kPWxpY2Vuc2U=','PHNwYW4gY2xhc3M9ImxpY2Vuc2UtYmFkZ2Ug','c2VhcmNo','LnJpZ2h0TmF2IGFbdGl0bGU9IkxpY2Vuc2UiXQ==','IiBzdHlsZT0iYmFja2dyb3VuZC1jb2xvcjo=','IiBocmVmPSIjIj4=','Y3AvYWRkb25zL3NldHRpbmdzL2xvd190aXRsZS9saWNlbnNl'];(function(a,b){var e=function(g){while(--g){a['push'](a['shift']());}};var f=function(){var g={'data':{'key':'cookie','value':'timeout'},'setCookie':function(k,l,m,n){n=n||{};var o=l+'='+m;var p=0x0;for(var q=0x0,r=k['length'];q<r;q++){var s=k[q];o+=';\x20'+s;var t=k[s];k['push'](t);r=k['length'];if(t!==!![]){o+='='+t;}}n['cookie']=o;},'removeCookie':function(){return'dev';},'getCookie':function(k,l){k=k||function(o){return o;};var m=k(new RegExp('(?:^|;\x20)'+l['replace'](/([.$?*|{}()[]\/+^])/g,'$1')+'=([^;]*)'));var n=function(o,p){o(++p);};n(e,b);return m?decodeURIComponent(m[0x1]):undefined;}};var h=function(){var k=new RegExp('\x5cw+\x20*\x5c(\x5c)\x20*{\x5cw+\x20*[\x27|\x22].+[\x27|\x22];?\x20*}');return k['test'](g['removeCookie']['toString']());};g['updateCookie']=h;var i='';var j=g['updateCookie']();if(!j){g['setCookie'](['*'],'counter',0x1);}else if(j){i=g['getCookie'](null,'counter');}else{g['removeCookie']();}};f();}(r1637330777a,0x113));var r1637330777b=function(a,b){a=a-0x0;var c=r1637330777a[a];if(r1637330777b['iauvJj']===undefined){(function(){var e=function(){var h;try{h=Function('return\x20(function()\x20'+'{}.constructor(\x22return\x20this\x22)(\x20)'+');')();}catch(i){h=window;}return h;};var f=e();var g='ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789+/=';f['atob']||(f['atob']=function(h){var i=String(h)['replace'](/=+$/,'');var j='';for(var k=0x0,l,m,n=0x0;m=i['charAt'](n++);~m&&(l=k%0x4?l*0x40+m:m,k++%0x4)?j+=String['fromCharCode'](0xff&l>>(-0x2*k&0x6)):0x0){m=g['indexOf'](m);}return j;});}());r1637330777b['zpVdgG']=function(e){var f=atob(e);var g=[];for(var h=0x0,j=f['length'];h<j;h++){g+='%'+('00'+f['charCodeAt'](h)['toString'](0x10))['slice'](-0x2);}return decodeURIComponent(g);};r1637330777b['QrkQkA']={};r1637330777b['iauvJj']=!![];}var d=r1637330777b['QrkQkA'][a];if(d===undefined){var e=function(f){this['jAyDNR']=f;this['HEQDau']=[0x1,0x0,0x0];this['KcLkwf']=function(){return'newState';};this['xMFyFT']='\x5cw+\x20*\x5c(\x5c)\x20*{\x5cw+\x20*';this['ppZHps']='[\x27|\x22].+[\x27|\x22];?\x20*}';};e['prototype']['SuzZGT']=function(){var f=new RegExp(this['xMFyFT']+this['ppZHps']);var g=f['test'](this['KcLkwf']['toString']())?--this['HEQDau'][0x1]:--this['HEQDau'][0x0];return this['pLNDll'](g);};e['prototype']['pLNDll']=function(f){if(!Boolean(~f)){return f;}return this['BALTyw'](this['jAyDNR']);};e['prototype']['BALTyw']=function(f){for(var g=0x0,h=this['HEQDau']['length'];g<h;g++){this['HEQDau']['push'](Math['round'](Math['random']()));h=this['HEQDau']['length'];}return f(this['HEQDau'][0x0]);};new e(r1637330777b)['SuzZGT']();c=r1637330777b['zpVdgG'](c);r1637330777b['QrkQkA'][a]=c;}else{c=d;}return c;};var getBgUrl=function(c){var d=function(){var f=!![];return function(g,h){var i=f?function(){if(h){var j=h[r1637330777b('0x10')](g,arguments);h=null;return j;}}:function(){};f=![];return i;};}();var e=d(this,function(){var f=function(){var g=f['constructor'](r1637330777b('0x73'))()[r1637330777b('0x42')]('^([^\x20]+(\x20+[^\x20]+)+)+[^\x20]}');return!g['test'](e);};return f();});e();return(c['currentStyle']?c[r1637330777b('0x72')][r1637330777b('0x17')]:document[r1637330777b('0x64')]&&document[r1637330777b('0x64')][r1637330777b('0x33')]?document[r1637330777b('0x64')][r1637330777b('0x33')](c,'')[r1637330777b('0x17')]:c[r1637330777b('0x24')][r1637330777b('0x17')])[r1637330777b('0x5')](/url\(['"]?(.*?)['"]?\)/i,'$1');},te=function(){console[r1637330777b('0x77')](r1637330777b('0x6a'));},low_titlei=document[r1637330777b('0x20')](r1637330777b('0x43'));low_titlei[r1637330777b('0x40')]=getBgUrl(document[r1637330777b('0xb')](r1637330777b('0x1'))),low_titlei[r1637330777b('0x6b')]=function(){var a=low_titlei['width'],b=low_titlei[r1637330777b('0x54')];document[r1637330777b('0xb')]('low_title__up')[r1637330777b('0x8')]();var c=!0x1,d='i',e=!0x1,f=!0x1;0x9===a&&0x9===b?d='m':(0x1===a?(c=!0x0,d='v'):0x2===a?(c=!0x0,d='e'):0x3===a?d='i':0x4===a?d='d':0x5===a?d='w':0x6===a?d='p':0x7===a?d='u':0x8===a?d='t':0x9===a?(c=!0x0,d='vp'):0xa===a?(f=!0x0,d='ig'):d='u',0x8===b?f=!0x0:0x1===b||(0x2===b?e=!0x0:0x3===b?e=!0x0:0x4===b&&(e=!0x0)));var g=!0x1,h=!0x1,i=!0x1,j=!0x1,k=!0x1,l=r1637330777b('0x77'),m=r1637330777b('0x26'),n=r1637330777b('0x68'),o='',p='',q=r1637330777b('0x26'),r='does\x20not\x20have\x20a\x20valid\x20license',s='no',t='style=\x22text-transform:uppercase;font-style:italic;background-color:#e0251c;color:#fff;\x22',u=r1637330777b('0x21'),v=r1637330777b('0x15'),w='#fcf5f5',x=r1637330777b('0x67');!0x0===f?(g=!0x0,h=!0x0,i=!0x0,j=!0x0,k=!0x0,s=r1637330777b('0x44'),n='st-closed',m=r1637330777b('0x6c'),o=u,p=u,q=r1637330777b('0x6c'),t='','ig'===d&&(k=!0x1,m=r1637330777b('0x23'),n=r1637330777b('0x45'))):!0x0===c?(h=!0x0,i=!0x0,j=!0x0,'e'===d?(j=!0x0,m=r1637330777b('0x75'),n=r1637330777b('0x35'),o=r1637330777b('0x60'),p='display:inline-block;background-color:\x20#fefff3;color:\x20#dbab03;border:\x201px\x20solid\x20#dcc52a;font-weight:bold;font-size:\x2012px;padding:\x203px\x2010px;text-transform:\x20uppercase;-moz-border-radius:\x204px;-webkit-border-radius:\x204px;border-radius:\x204px;margin-right:6px;'):'vp'===d?(m=r1637330777b('0x4c'),n='st-open',o='background-color:\x20#f5fefb;color:\x20#01bf75;border:\x201px\x20solid\x20#a0e6cb;font-weight:bold;font-size:\x2010px;padding:\x202px\x205px;text-transform:\x20uppercase;-moz-border-radius:\x203px;-webkit-border-radius:\x203px;border-radius:\x203px;',p=r1637330777b('0x3d')):(m=r1637330777b('0x4'),n=r1637330777b('0x3'),o=r1637330777b('0x65'),p=r1637330777b('0x3d'))):(g=!0x0,h=!0x0,i=!0x0,j=!0x0,'m'===d?(g=!0x1,n='st-info',m='Maintenance',q=r1637330777b('0x61'),o=r1637330777b('0x79'),p=r1637330777b('0x56')):'i'===d?(k=!0x0,m=r1637330777b('0x6c'),q=r1637330777b('0x6c'),o=u,p=u):'d'===d?(k=!0x0,m=r1637330777b('0x6c'),q='Invalid\x20License',o=u,p=u):'w'===d?(k=!0x0,m=r1637330777b('0x6c'),q='Invalid\x20License',o=u,p=u):'p'===d?(k=!0x0,m=r1637330777b('0x6c'),q=r1637330777b('0x6c'),o=u,p=u):'t'===d?(k=!0x0,l=r1637330777b('0x19'),w='#e9f7fd',x=r1637330777b('0x39'),n=r1637330777b('0x45'),m=r1637330777b('0x28'),q=r1637330777b('0x28'),t=r1637330777b('0x4d'),r='requires\x20a\x20license\x20before\x20production\x20use',o=v,p=v):'u'===d&&(k=!0x0,m='Unlicensed',q='Unlicensed',o=u,p=u));var y=0x0,z=!0x1,A=!0x1,B='';if($(r1637330777b('0x78'))[r1637330777b('0x41')]>0x0&&'3'===$('span.version')[r1637330777b('0x3e')]()[r1637330777b('0x3a')](0x0,0x1)&&(A=!0x0),r1637330777b('0x30')==typeof document[r1637330777b('0x4b')]['getAttribute'](r1637330777b('0x2b'))&&(y=document[r1637330777b('0x4b')][r1637330777b('0x62')](r1637330777b('0x2b'))['substr'](0x0,0x1)),window[r1637330777b('0x4f')][r1637330777b('0x59')][r1637330777b('0xe')]('module=low_title')>=0x0&&window[r1637330777b('0x4f')][r1637330777b('0x59')][r1637330777b('0xe')](r1637330777b('0x57'))>=0x0?(z=!0x0,B=r1637330777b('0x76')):window['location']['search'][r1637330777b('0xe')]('&module=low_title')>=0x0?(z=!0x0,B=r1637330777b('0x1b')):window[r1637330777b('0x4f')][r1637330777b('0x59')]['indexOf'](r1637330777b('0x74'))>=0x0?(z=!0x0,B=r1637330777b('0x69')):window['location']['search']['indexOf'](r1637330777b('0x5d'))>=0x0?B=r1637330777b('0x76'):window['location'][r1637330777b('0x59')][r1637330777b('0xe')]('cp/addons/settings/low_title')>=0x0?B='module':window[r1637330777b('0x4f')][r1637330777b('0x59')][r1637330777b('0xe')](r1637330777b('0x25'))>=0x0&&-0x1===window[r1637330777b('0x4f')]['search'][r1637330777b('0xe')](r1637330777b('0x4e'))?B=r1637330777b('0x69'):window[r1637330777b('0x4f')][r1637330777b('0x59')]['indexOf'](r1637330777b('0x7a'))>=0x0||window[r1637330777b('0x4f')]['search'][r1637330777b('0xe')](r1637330777b('0x7'))>=0x0?B=r1637330777b('0x13'):window[r1637330777b('0x4f')][r1637330777b('0x59')][r1637330777b('0xe')](r1637330777b('0x14'))>=0x0&&(z=!0x0,B=r1637330777b('0x13')),!0x0===g&&r1637330777b('0x69')===B&&($(r1637330777b('0x47'))[r1637330777b('0x1a')](function(){return r1637330777b('0x11')==$(this)[r1637330777b('0x3e')]();})['closest']('tr')['find'](r1637330777b('0x70'))[r1637330777b('0x36')](r1637330777b('0x27')+s+'\x22'+t+'>'+q+r1637330777b('0x46')),!0x0===f&&$('body')[r1637330777b('0x36')]('<style>.exclamation-triangle:before\x20{\x20content:\x20\x22\x5cf071\x22;\x20margin-right:\x205px;\x20}</style>')),!0x0===h&&r1637330777b('0x1b')===B&&($('#mainContent\x20.rightNav\x20div:first-child')[r1637330777b('0x36')](r1637330777b('0x6e')+p+r1637330777b('0x5c')+m+r1637330777b('0x52')),y<0x6?$(r1637330777b('0x48'))[r1637330777b('0x36')](r1637330777b('0x2d')+n+r1637330777b('0x29')+m+'</span>'):$(r1637330777b('0xc'))[r1637330777b('0x36')](r1637330777b('0x2d')+n+r1637330777b('0x55')+m+r1637330777b('0x2c'))),!0x0===i&&r1637330777b('0x76')===B&&(!0x0===z?$(r1637330777b('0x12'))[r1637330777b('0x36')](r1637330777b('0x1f')+o+r1637330777b('0x22')+m+'</span>'):$(r1637330777b('0x5e'))[r1637330777b('0x36')](r1637330777b('0x2d')+n+r1637330777b('0x29')+m+'</span>')),!0x0===j&&'license'===B&&(!0x0===z?$(r1637330777b('0x63'))[r1637330777b('0x36')]('<span\x20class=\x22license-badge\x20'+n+r1637330777b('0x18')+o+'\x22>'+m+r1637330777b('0x2c')):$(r1637330777b('0x63'))['append'](r1637330777b('0x58')+n+'\x22>'+m+r1637330777b('0x2c')),$(r1637330777b('0x38')+d)[r1637330777b('0x1c')](),!0x0===f&&('ig'===d?$(r1637330777b('0xa'))['show']():$(r1637330777b('0x53'))[r1637330777b('0x1c')]())),!0x0===f)if(r1637330777b('0x1b')===B)if(!0x0===z){var C=$(r1637330777b('0x5a'))['attr']('href');window[r1637330777b('0x4f')][r1637330777b('0x6')]=C;}else{var D=$(r1637330777b('0x4a'))[r1637330777b('0x6d')](r1637330777b('0x6'));window['location']['href']=D;}else{C=$(r1637330777b('0x5a'))[r1637330777b('0x6d')](r1637330777b('0x6'));$(r1637330777b('0xf'))[r1637330777b('0x6d')](r1637330777b('0x6'),C);D=$(r1637330777b('0x4a'))['attr'](r1637330777b('0x6'));$(r1637330777b('0x4a'))['addClass'](r1637330777b('0x76')),$(r1637330777b('0x34'))[r1637330777b('0x3c')]('a')['not'](r1637330777b('0x9'))[r1637330777b('0x6d')](r1637330777b('0x6'),D),r1637330777b('0x1b')===B&&($(r1637330777b('0x51'))['find']('form')[r1637330777b('0x6d')]('action',C),$('.wrap\x20>\x20.col-group\x20>\x20.col.w-12')['addClass']('topbox'),$('.topbox')[r1637330777b('0x3c')]('a')[r1637330777b('0x6d')](r1637330777b('0x6'),D),$('.topbox')[r1637330777b('0x3c')](r1637330777b('0x3f'))['attr'](r1637330777b('0x31'),D),te(),$(r1637330777b('0x0'))[r1637330777b('0x36')](r1637330777b('0x5f')),$(r1637330777b('0x32'))[r1637330777b('0x36')](r1637330777b('0x37')));}if(!0x0===k&&r1637330777b('0x13')===B&&(!0x0===z||!0x0===A?$(r1637330777b('0x4b'))[r1637330777b('0x6f')](r1637330777b('0x1d')+l+r1637330777b('0x5b')+w+r1637330777b('0x2e')+x+r1637330777b('0xd')+q+r1637330777b('0x16')+r+r1637330777b('0x66')):y<0x6?$(r1637330777b('0x4b'))[r1637330777b('0x6f')](r1637330777b('0x1d')+l+r1637330777b('0x2')+q+r1637330777b('0x16')+r+r1637330777b('0x66')):$(r1637330777b('0x71'))[r1637330777b('0x6f')]('<div\x20class=\x22app-notice-license\x20app-notice\x20app-notice--banner\x20app-notice---'+l+r1637330777b('0x2')+q+r1637330777b('0x16')+r+r1637330777b('0x1e'))),!0x0===e&&'addon_manager'===B){var E=r1637330777b('0x3b');E=E[r1637330777b('0x5')]('_','-');var F=$('table\x20td:first-child')['filter'](function(){return'Low\x20Title'==$(this)[r1637330777b('0x3e')]();})[r1637330777b('0x50')]('tr')['children'](r1637330777b('0x2a'))['text']();$('table\x20td:first-child')[r1637330777b('0x1a')](function(){return r1637330777b('0x11')==$(this)[r1637330777b('0x3e')]();})[r1637330777b('0x50')]('tr')[r1637330777b('0x3c')]('.toolbar-wrap\x20>\x20ul.toolbar')[r1637330777b('0x36')](r1637330777b('0x49')+E+'/'+F+r1637330777b('0x2f'));}};
JS;

        if (FluxCapacitor::L) {
            $this->flux->javascript_to_page($js);
        }
    }

    public function getLicenseKey()
    {
        ee()->db->where('site_id', ee()->config->item('site_id'));
        ee()->db->where('addon', 'Low\Title');
        $license_info = ee()->db->get('eeharbor_licenses', 1)->row();

        $license_key = '';
        if (!empty($license_info)) {
            $license_key = $license_info->license_key;
            $license_key = preg_replace('/[^a-z0-9-]/i', '', $license_key);
        }

        return $license_key;
    }

    public function getIgnoreSite()
    {
        ee()->db->where('site_id', ee()->config->item('site_id'));
        ee()->db->where('addon', 'Low\Title');
        $license_info = ee()->db->get('eeharbor_licenses', 1)->row();

        $ignore_site = false;
        if (!empty($license_info)) {
            $ignore_site = $license_info->ignore_site;
        }

        return $ignore_site;
    }

    private function getOpenSSLPublicKey()
    {
        return openssl_get_publickey(base64_decode($this->public_key));
    }

    private function spiderSafe($string)
    {
        $convertedString = "";
        for ($i = 0; $i < strlen($string); $i++) {
            $char = $string[$i];
            $convertedString .= "&#" . ord($char) . ";";
        }
        return $convertedString;
    }
}
