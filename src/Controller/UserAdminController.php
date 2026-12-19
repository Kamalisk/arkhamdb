<?php

namespace App\Controller;

use Symfony\Component\HttpFoundation\Request;

class UserAdminController extends BaseController
{
	public function findAction()
	{
		return $this->render('Admin/find_user.html.twig', [
				'pagetitle' => "Admin"
		]);
	}

	public function processAction(Request $request)
	{
		$parameters = $request->request->all();

		$entityManager = $this->getDoctrine()->getManager();
		$user = null;

		if($request->request->get('username')) {
			$user = $entityManager->getRepository(\App\Entity\User::class)->findOneBy(['username' => $request->request->get('username')]);
		} else if($request->request->get('id')) {
			$user = $entityManager->getRepository(\App\Entity\User::class)->find($request->request->get('id'));
		}

		if(!$user) {
			$this->addFlash('warning', "Cannot find user");
			return $this->redirect($this->generateUrl('admin_find_user'));
		}

		return $this->redirect($this->generateUrl('admin_show_user', [ 'user_id' => $user->getId() ]));
	}

	public function showAction($user_id)
	{
		$entityManager = $this->getDoctrine()->getManager();
		/* @var $user \App\Entity\User */
		$user = $entityManager->getRepository(\App\Entity\User::class)->find($user_id);
		if(!$user) {
			throw $this->createNotFoundException("User not found");
		}

		return $this->render('Admin/user_admin.html.twig', [
				'pagetitle' => "User Admin",
				'user' => $user,
		]);
	}
	
	public function toggleLockedAction(Request $request, $user_id)
	{
		if (!$this->isCsrfTokenValid('admin-lock-'.$user_id, $request->request->get('_token'))) {
			throw $this->createAccessDeniedException('Invalid CSRF token.');
		}
		$entityManager = $this->getDoctrine()->getManager();
		/* @var $user \App\Entity\User */
		$user = $entityManager->getRepository(\App\Entity\User::class)->find($user_id);
		if(!$user) {
			throw $this->createNotFoundException("User not found");
		}
		
		$user->setLocked(!$user->isLocked());
		$entityManager->flush();
		
		return $this->redirect($this->generateUrl('admin_show_user', [ 'user_id' => $user->getId() ]));
	}

	public function decklistsAction($user_id)
	{
		$entityManager = $this->getDoctrine()->getManager();
		/* @var $user \App\Entity\User */
		$user = $entityManager->getRepository(\App\Entity\User::class)->find($user_id);
		if(!$user) {
			throw $this->createNotFoundException("User not found");
		}
	
		return $this->render('Admin/user_decklists.html.twig', [
				'pagetitle' => "User Admin",
				'user' => $user,
		]);
	}
	
	public function deleteDecklistAction(Request $request, $decklist_id)
	{
		if (!$this->isCsrfTokenValid('admin-decklist-delete-'.$decklist_id, $request->request->get('_token'))) {
			throw $this->createAccessDeniedException('Invalid CSRF token.');
		}
		$entityManager = $this->getDoctrine()->getManager();
		
		/* @var $decklist \App\Entity\Decklist */
		$decklist = $entityManager->getRepository(\App\Entity\Decklist::class)->find($decklist_id);
		if(!$decklist) {
			throw $this->createNotFoundException("Decklist not found");
		}
	
		// first we remove the foreign keys in Decklist and Deck pointing to this decklist
		
		$successors = $entityManager->getRepository(\App\Entity\Decklist::class)->findBy(array(
				'precedent' => $decklist
		));
		foreach($successors as $successor) {
			/* @var $successor \App\Entity\Decklist */
			$successor->setPrecedent(null);
		}
		
		$children = $entityManager->getRepository(\App\Entity\Deck::class)->findBy(array(
				'parent' => $decklist
		));
		foreach($children as $child) {
			/* @var $child \App\Entity\Deck */
			$child->setParent(null);
		}
		
		$entityManager->flush();
		
		// then we remove the decklist itself
		
		$entityManager->remove($decklist);
		$entityManager->flush();
	
		return $this->redirect($this->generateUrl('admin_user_decklists_show', [ 'user_id' => $decklist->getUser()->getId() ]));
	}

	public function commentsAction($user_id)
	{
		$entityManager = $this->getDoctrine()->getManager();
		/* @var $user \App\Entity\User */
		$user = $entityManager->getRepository(\App\Entity\User::class)->find($user_id);
		if(!$user) {
			throw $this->createNotFoundException("User not found");
		}
	
		return $this->render('Admin/user_comments.html.twig', [
				'pagetitle' => "User Admin",
				'user' => $user,
		]);
	}
	
	public function toggleHiddenCommentAction(Request $request, $comment_id)
	{
		if (!$this->isCsrfTokenValid('admin-comment-hide-'.$comment_id, $request->request->get('_token'))) {
			throw $this->createAccessDeniedException('Invalid CSRF token.');
		}
		$entityManager = $this->getDoctrine()->getManager();
		/* @var $comment \App\Entity\Comment */
		$comment = $entityManager->getRepository(\App\Entity\Comment::class)->find($comment_id);
		if(!$comment) {
			throw $this->createNotFoundException("Comment not found");
		}
		
		$comment->setIsHidden(!$comment->getIsHidden());
		$entityManager->flush();
		
		return $this->redirect($this->generateUrl('admin_user_comments_show', [ 'user_id' => $comment->getUser()->getId() ]));
	}

	public function deleteCommentAction(Request $request, $comment_id)
	{
		if (!$this->isCsrfTokenValid('admin-comment-delete-'.$comment_id, $request->request->get('_token'))) {
			throw $this->createAccessDeniedException('Invalid CSRF token.');
		}
		$entityManager = $this->getDoctrine()->getManager();
		/* @var $comment \App\Entity\Comment */
		$comment = $entityManager->getRepository(\App\Entity\Comment::class)->find($comment_id);
		if(!$comment) {
			throw $this->createNotFoundException("Comment not found");
		}
	
		$entityManager->remove($comment);
		$entityManager->flush();
	
		return $this->redirect($this->generateUrl('admin_user_comments_show', [ 'user_id' => $comment->getUser()->getId() ]));
	}
}
