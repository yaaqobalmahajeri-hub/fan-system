<?php
class AuditMiddleware
{
    public function handle($request)
    {
        // Audit stub: in production write audit logs
        return true;
    }
}
