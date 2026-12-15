<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Visits that start in the address bar (typed, autocompleted or bookmarked) begin at the home page.
 * Browsers mark those "Sec-Fetch-Site: none"; clicks, redirects and form posts inside the site do not.
 */
class HomeEntryFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        if ($request->getMethod() === 'GET'
            && $request->getHeaderLine('Sec-Fetch-Site') === 'none'
            && $request->getHeaderLine('Sec-Fetch-Mode') === 'navigate'
            && trim($request->getUri()->getRoutePath(), '/') !== '') {
            return redirect()->to('/');
        }
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
    }
}
