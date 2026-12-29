<?php

namespace App\Controller;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

class CollectionController extends BaseController {
    public function packsAction($reloaduser = false) {
        // chapter => categories
        $chapters = [];
        $replaced_categories = [];
        //$categories[] = ["label" => "Core", "packs" => []];
        //
        $list_cycles = $this->getDoctrine()->getRepository(\App\Entity\Cycle::class)->findBy([], ["position" => "ASC"]);
        $owned_packs = $this->getUser()->getOwnedPacks();
        $oPacks = [];
        if ($owned_packs) {
            $oPacks = explode(',', $owned_packs);
        }

        foreach ($list_cycles as $cycle) {
            $size = count($cycle->getPacks());
            if ($cycle->getPosition() == 0 || $size == 0) {
                continue;
            }
            $first_pack = $cycle->getPacks()[0];
            /*
            if ($size === 1 && $first_pack->getName() == $cycle->getName()) {
                $checked = count($oPacks) ? in_array($first_pack->getId(), $oPacks) : ($first_pack->getDateRelease() != null);
                $categories[0]["packs"][] = ["code" => $first_pack->getCode(), "id" => $first_pack->getId(), "label" => $first_pack->getName(), "checked" => $checked, "future" => $first_pack->getDateRelease() === null];
                if ($first_pack->getCode() == 'core') {
                    //Core 2
                    $checked = count($oPacks) ? in_array($first_pack->getId()."-2", $oPacks) : ($first_pack->getDateRelease() != null);
                    $categories[0]["packs"][] = ["code" => $first_pack->getCode(), "id" => $first_pack->getId().'-2', "label" => "2", "checked" => $checked, "future" => $first_pack->getDateRelease() === null];
                    //Core 3
                    //$checked = count($oPacks) ? in_array($first_pack->getId()."-3", $oPacks) : ($first_pack->getDateRelease() != null);
                    //$categories[0]["packs"][] = ["code" => $first_pack->getCode(), "id" => $first_pack->getId().'-3', "label" => "3", "checked" => $checked, "future" => $first_pack->getDateRelease() === null];
                }
            } else {
            */
            $replaced_category = ["label" => $cycle->getName(), "packs" => []];
            $chapter_packs = [];
            foreach ($cycle->getPacks() as $pack) {
                $chapter = $pack->getChapter() ?: 1;
                $checked = count($oPacks) ? in_array($pack->getId(), $oPacks) : ($pack->getDateRelease() != null);
                if ($pack->getReplaced()) {
                    $replaced_category['packs'][] = ["code" => $pack->getCode(), "id" => $pack->getId(), "label" => $pack->getName(), "checked" => $checked, "future" => $pack->getDateRelease() === null];
                } else {
                    $chapter_packs[$chapter][] = ["code" => $pack->getCode(), "id" => $pack->getId(), "label" => $pack->getName(), "checked" => $checked, "future" => $pack->getDateRelease() === null];
                }
                if ($pack->getCode() == 'core') {
                    $checked = count($oPacks) ? in_array($pack->getId()."-2", $oPacks) : ($pack->getDateRelease() != null);
                    if ($pack->getReplaced()) {
                        $replaced_category["packs"][] = ["code" => $pack->getCode(), "id" => $pack->getId().'-2', "label" => "2", "checked" => $checked, "future" => $pack->getDateRelease() === null];
                    } else {
                        $chapter_packs[$chapter][] = ["code" => $pack->getCode(), "id" => $pack->getId().'-2', "label" => "2", "checked" => $checked, "future" => $pack->getDateRelease() === null];
                    }
                }
            }

            foreach ($chapter_packs as $chapter => $packs) {
                $chapters[$chapter][] = ["label" => $cycle->getName(), "packs" => $packs];
            }
            if (count($replaced_category['packs']) > 0) {
                $replaced_categories[] = $replaced_category;
            }
        }
        // newest chapter first
        krsort($chapters);

        return $this->render('Collection/collection.html.twig', [
            'pagetitle' =>  "My Collection",
            'chapters' => $chapters,
            'replaced_categories' => $replaced_categories,
            'reloaduser' => $reloaduser
        ]);
    }
    public function savePacksAction(Request $request) {
        $selectedPacks = $request->get('selected-packs');
        if (preg_match('/[^0-9\-,]/', $selectedPacks)) {
            return new Response('Invalid pack selection.');
        }
        $em = $this->getDoctrine()->getManager();
        $user = $this->getUser();
        $user->setOwnedPacks($selectedPacks);
        $em->persist($user);
        $em->flush();
        $this->get('session')->getFlashBag()->set('notice', "Collection saved.");
        return $this->redirect($this->get('router')->generate('collection_packs'));
    }
}

?>