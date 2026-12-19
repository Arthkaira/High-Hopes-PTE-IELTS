        <footer class="footer">
            <div class="card">
                <div class="card-body">
                    <div class="d-sm-flex justify-content-center justify-content-sm-between">
                        <span class="text-muted text-center text-sm-left d-block d-sm-inline-block">Copyright © 2026 <a href="https://www.arthkaira.com.au/" class="text-muted" target="_blank">Arthkaira</a> | All rights reserved.</span>
                        <span class="float-none float-sm-right d-block mt-1 mt-sm-0 text-center text-muted">Made with ❤️ <a href="https://www.arthkaira.com.au/our-team" target="_blank" class="text-muted">@Team Arthkaira</a> - AI Automation &amp; Digital Growth</span>
                    </div>
                </div>    
            </div>        
        </footer>
<?php
$vcHcbNotifyPartial = function_exists('vc_admin_app_path')
    ? vc_admin_app_path() . DIRECTORY_SEPARATOR . 'hcb' . DIRECTORY_SEPARATOR . 'nfhcb.php'
    : '';

if (is_string($vcHcbNotifyPartial) && $vcHcbNotifyPartial !== '' && is_file($vcHcbNotifyPartial)) {
    require $vcHcbNotifyPartial;
}
?>
