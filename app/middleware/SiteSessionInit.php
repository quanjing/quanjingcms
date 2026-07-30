<?php

namespace app\middleware;

use app\index\support\MemberSession;
use Closure;
use think\App;
use think\Request;
use think\Response;
use think\Session;

class SiteSessionInit
{
    public function __construct(protected App $app, protected Session $session)
    {
    }

    public function handle(Request $request, Closure $next): Response
    {
        $remember = MemberSession::isRememberEnabled(
            $request->cookie(MemberSession::REMEMBER_COOKIE, '')
        );
        $expire = $remember
            ? MemberSession::REMEMBER_EXPIRE
            : (int) $this->app->config->get('session.expire', 3600);

        $this->app->config->set(['expire' => $expire], 'session');

        $varSessionId = (string) $this->app->config->get('session.var_session_id', '');
        $cookieName = $this->session->getName();

        if ($varSessionId !== '' && $request->request($varSessionId)) {
            $sessionId = $request->request($varSessionId);
        } else {
            $sessionId = $request->cookie($cookieName);
        }

        if ($sessionId) {
            $this->session->setId($sessionId);
        }

        $this->session->init();
        $request->withSession($this->session);

        /** @var Response $response */
        $response = $next($request);
        $response->setSession($this->session);

        $cookieExpire = $remember ? MemberSession::REMEMBER_EXPIRE : 0;
        $this->app->cookie->set($cookieName, $this->session->getId(), $cookieExpire);

        return $response;
    }

    public function end(Response $response): void
    {
        $this->session->save();
    }
}
