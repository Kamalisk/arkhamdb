<?php

namespace App\Controller;


class AdminController extends BaseController
{
	public function indexAction()
	{
		return $this->render('Admin/index.html.twig');
	}
}
