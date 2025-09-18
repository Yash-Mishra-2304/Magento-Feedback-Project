<?php
namespace EMP2407399\ProductFeedback\Model\ResourceModel\Feedback;

use Magento\Framework\Model\ResourceModel\Db\Collection\AbstractCollection;

class Collection extends AbstractCollection
{
    protected function _construct()
    {
        $this->_init(
            \EMP2407399\ProductFeedback\Model\Feedback::class,
            \EMP2407399\ProductFeedback\Model\ResourceModel\Feedback::class
        );
    }
}