<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\Media;
use Siganushka\GenericBundle\Controller\Crud\Web\DeleteTrait;
use Siganushka\GenericBundle\Controller\Crud\Web\IndexTrait;
use Siganushka\MediaBundle\Form\MediaUploadType;
use Siganushka\MediaBundle\Form\Type\MediaType;
use Siganushka\MediaBundle\Repository\MediaRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Validator\Constraints\NotBlank;

#[Route('/media', requirements: ['id' => '[0-9a-fA-F]{32}'])]
class MediaController extends AbstractController
{
    use IndexTrait;
    use DeleteTrait;

    public function __construct()
    {
        $this->configureCrud(
            entityName: Media::class,
            entityIdentifier: 'hash',
        );
    }

    #[Route('/MediaUploadType')]
    public function MediaUploadType(Request $request): Response
    {
        $form = $this->createForm(MediaUploadType::class)
            ->add('submit', SubmitType::class)
        ;

        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            dd(__METHOD__, $form->getData());
        }

        return $this->render('media/form.html.twig', [
            'form' => $form,
        ]);
    }

    #[Route('/MediaType')]
    public function MediaType(Request $request, MediaRepository $repository): Response
    {
        $media = $repository->findBy([], ['id' => \SortDirection::Ascending]);
        $data = [
            'media1' => $media[0] ?? null,
            'media3' => $media[0] ?? null,
        ];

        $builder = $this->createFormBuilder($data)
            ->add('media0', MediaType::class, [
                'label' => '默认状态',
                'rule' => 'test_img',
                'required' => false,
            ])
            ->add('media1', MediaType::class, [
                'label' => '有值状态',
                'rule' => 'test_img',
                'required' => false,
            ])
            ->add('media2', MediaType::class, [
                'label' => '禁用状态',
                'rule' => 'test_img',
                'required' => false,
                'disabled' => true,
            ])
            ->add('media3', MediaType::class, [
                'label' => '有值禁用状态',
                'rule' => 'test_img',
                'required' => false,
                'disabled' => true,
            ])
            ->add('media4', MediaType::class, [
                'label' => '自定义尺寸(38*38px)',
                'rule' => 'test_img',
                'style' => 'width: 38px; height: 38px',
                'required' => false,
            ])
            ->add('media5', MediaType::class, [
                'label' => '自定义尺寸(16:9)',
                'rule' => 'test_img',
                'style' => 'width: 320px; height: auto; aspect-ratio: 16/9',
                'required' => false,
            ])
            ->add('media6', MediaType::class, [
                'label' => '仅限图片',
                'rule' => 'test_img',
                'icon' => 'img',
                'required' => false,
            ])
            ->add('media7', MediaType::class, [
                'label' => '仅限视频',
                'rule' => 'test_video',
                'icon' => 'file',
                'style' => 'width: 320px; height: auto; aspect-ratio: 16/9',
                'required' => false,
            ])
            ->add('media8', MediaType::class, [
                'label' => '仅限 PDf',
                'rule' => 'test_pdf',
                'required' => false,
            ])
            ->add('media9', MediaType::class, [
                'label' => '必填',
                'rule' => 'test_img',
                'constraints' => new NotBlank(),
            ])
            ->add('submit', SubmitType::class)
        ;

        $form = $builder->getForm();
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            dd(__METHOD__, $form->getData());
        }

        return $this->render('media/form.html.twig', [
            'form' => $form,
        ]);
    }
}
