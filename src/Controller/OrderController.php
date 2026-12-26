<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\Order;
use App\Repository\OrderRepository;
use Doctrine\ORM\EntityManagerInterface;
use Knp\Component\Pager\PaginatorInterface;
use Siganushka\GenericBundle\Controller\Crud\Web\DeleteTrait;
use Siganushka\GenericBundle\Controller\Crud\Web\EditTrait;
use Siganushka\GenericBundle\Controller\Crud\Web\IndexTrait;
use Siganushka\GenericBundle\Controller\Crud\Web\NewTrait;
use Siganushka\GenericBundle\Controller\Crud\Web\ShowTrait;
use Siganushka\GenericBundle\Dto\PageQueryDto;
use Siganushka\OrderBundle\Dto\OrderQueryDto;
use Siganushka\OrderBundle\Form\OrderItemType;
use Siganushka\OrderBundle\Form\OrderType;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Target;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapQueryString;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Workflow\WorkflowInterface;

#[Route('/orders', requirements: ['id' => '[0-9a-zA-Z]+'])]
class OrderController extends AbstractController
{
    use IndexTrait;
    use NewTrait;
    use ShowTrait;
    use EditTrait;
    use DeleteTrait;

    public function __construct(protected readonly OrderRepository $repository)
    {
        $this->configureCrud(
            entityName: Order::class,
            entityForm: OrderType::class,
            entityIdentifier: 'number',
            transactionUsed: true,
        );
    }

    #[Route]
    public function index(PaginatorInterface $paginator, PageQueryDto $page, #[MapQueryString] OrderQueryDto $dto): Response
    {
        $qb = $this->repository->createQueryBuilderWithQueryDto('o', $dto);
        $query = $this->repository->prepareQuery($qb->getQuery());

        $countForState = $this->repository->countByStateMapping();

        $pagination = $paginator->paginate($query, $page->page, $page->size);

        return $this->render('order/index.html.twig', compact('pagination', 'dto', 'countForState'));
    }

    #[Route('/{number}/workflow/{transition}')]
    public function workflow(Request $request, EntityManagerInterface $entityManager, #[Target('order')] WorkflowInterface $workflow, string $number, string $transition): Response
    {
        $entity = $this->repository->findOneByNumber($number)
            ?? throw $this->createNotFoundException();

        $redirectUrl = $request->headers->get('referer')
            ?? $this->generateUrl('app_order_index');

        try {
            $entityManager->wrapInTransaction(static function (EntityManagerInterface $em) use ($workflow, $entity, $transition) {
                $workflow->apply($entity, $transition);
                $em->flush();
            });

            $this->addFlash('success', 'Your changes were saved!');

            return $this->redirect($redirectUrl);
        } catch (\Throwable $th) {
            $this->addFlash('danger', $th->getMessage());

            return $this->redirect($redirectUrl);
        }
    }

    #[Route('/OrderType')]
    public function OrderType(Request $request): Response
    {
        $form = $this->createForm(OrderType::class)
            ->add('submit', SubmitType::class)
        ;

        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            dd(__METHOD__, $form->getData());
        }

        return $this->render('order/form.html.twig', [
            'form' => $form,
        ]);
    }

    #[Route('/OrderItemType')]
    public function OrderItemType(Request $request): Response
    {
        $form = $this->createForm(OrderItemType::class)
            ->add('submit', SubmitType::class)
        ;

        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            dd(__METHOD__, $form->getData());
        }

        return $this->render('order/form.html.twig', [
            'form' => $form,
        ]);
    }
}
