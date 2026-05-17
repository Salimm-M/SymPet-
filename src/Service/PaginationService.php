<?php

namespace App\Service;

use Knp\Component\Pager\PaginatorInterface;
use Knp\Component\Pager\Pagination\PaginationInterface;
use Symfony\Component\HttpFoundation\RequestStack;

/**
 * Service PaginationService
 * -------------------------
 * هاد السيرفيس مسؤول على تقسيم البيانات (Pagination) في أي بلاصة في السايت.
 */
class PaginationService {

    private $paginator;
    private $requestStack;

    public function __construct(PaginatorInterface $paginator, RequestStack $requestStack) {
        $this->paginator = $paginator;
        $this->requestStack = $requestStack;
    }

    /**
     * وظيفة التقسيم:
     * تأخذ الـ Query (مثلا المنتجات)، وتجيب الـ Page الحالية من الـ URL أوتوماتيكياً.
     *
     * @param mixed $target (Doctrine Query or Array)
     * @param int $limit عدد العناصر في كل صفحة
     */
    public function paginate($target, int $limit = 8): PaginationInterface {
        // جلب الـ Request الحالي لمعرفة رقم الصفحة من الـ URL (?page=2)
        $request = $this->requestStack->getCurrentRequest();
        $page = $request ? $request->query->getInt('page', 1) : 1;

        // عمل الـ Pagination
        return $this->paginator->paginate(
            $target, /* البيانات الجملية */
            $page,   /* رقم الصفحة الحالية */
            $limit   /* العدد الأقصى في الصفحة */
        );
    }
}
