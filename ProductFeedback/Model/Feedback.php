<?php
namespace EMP2407399\ProductFeedback\Model;

use Magento\Framework\Model\AbstractModel;

class Feedback extends AbstractModel
{
    protected function _construct()
    {
        $this->_init(\EMP2407399\ProductFeedback\Model\ResourceModel\Feedback::class);
    }
}