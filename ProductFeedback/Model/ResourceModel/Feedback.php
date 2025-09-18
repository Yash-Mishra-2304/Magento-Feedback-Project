<?php
namespace EMP2407399\ProductFeedback\Model\ResourceModel;

use Magento\Framework\Model\ResourceModel\Db\AbstractDb;

class Feedback extends AbstractDb
{
    protected function _construct()
    {
        $this->_init('product_feedback', 'feedback_id'); 
    }
}