<?php

class TwoFactorController extends TPage
{
    public function validate($param, $forceLogin = false)
    {
        try
        {
            if($forceLogin == false)
            {
                $login = TwoFactorService::validate();
                
                if(!TSession::getValue('waiting_two_factor'))
                {
                    throw new Exception('Permissão negada 1!');
                }
                
                if(!$login)
                {
                    throw new Exception('Permissão negada 2!');
                }
                
                if(TSession::getValue('login') != $login)
                {
                    throw new Exception('Permissão negada 3!');
                }
                
                $data = TSession::getValue('form_data_login');
            }
            else
            {
                $data = TSession::getValue('form_data_login');
                $login = $data->login;
            }
            
            TTransaction::open('permission');
            $user  = SystemUsers::newFromLogin($login);
            
            ApplicationAuthenticationService::loadSessionVars($user);
            
            if ($user)
            {
                ApplicationAuthenticationService::setUnit( $data->unit_id ?? null );
                ApplicationAuthenticationService::setLang( $data->lang_id ?? null );
                SystemAccessLogService::registerLogin();
                SystemAccessNotificationLogService::registerLogin();
                
                $frontpage = $user->frontpage;
                if (!empty($param['previous_class']) && $param['previous_class'] !== 'LoginForm')
                {
                    AdiantiCoreApplication::gotoPage($param['previous_class'], $param['previous_method'], unserialize($param['previous_parameters'])); // reload
                }
                else if ($frontpage instanceof SystemProgram and $frontpage->controller)
                {
                    AdiantiCoreApplication::gotoPage($frontpage->controller); // reload
                    TSession::setValue('frontpage', $frontpage->controller);
                }
                else
                {
                    AdiantiCoreApplication::gotoPage('EmptyPage'); // reload
                    TSession::setValue('frontpage', 'EmptyPage');
                }
            }
            
            TTransaction::close();
        }
        catch (Exception $e)
        {
            TSession::freeSession();
            new TMessage('error',$e->getMessage());
            sleep(2);
            TTransaction::rollback();
        }
    }
}
