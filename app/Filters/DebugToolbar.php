<?php

namespace App\Filters;

use CodeIgniter\Filters\DebugToolbar as FrameworkDebugToolbar;
use CodeIgniter\HTTP\IncomingRequest;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class DebugToolbar extends FrameworkDebugToolbar
{
    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        if ($request instanceof IncomingRequest && strcasecmp(trim($request->getUri()->getRoutePath(), '/'), 'sales/customerDisplay') === 0) {
            return null;
        }

        return parent::after($request, $response, $arguments);
    }
}
