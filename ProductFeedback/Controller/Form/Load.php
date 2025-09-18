<?php
namespace EMP2407399\ProductFeedback\Controller\Form;

use Magento\Framework\App\Action\Action;
use Magento\Framework\App\Action\Context;
use Magento\Framework\Controller\Result\JsonFactory;
use EMP2407399\ProductFeedback\Model\ResourceModel\Feedback\CollectionFactory;
use Magento\Framework\UrlInterface;

class Load extends Action
{
    protected $resultJsonFactory;
    protected $collectionFactory;
    protected $urlBuilder;

    public function __construct(
        Context $context,
        JsonFactory $resultJsonFactory,
        CollectionFactory $collectionFactory,
        UrlInterface $urlBuilder
    ) {
        parent::__construct($context);
        $this->resultJsonFactory = $resultJsonFactory;
        $this->collectionFactory = $collectionFactory;
        $this->urlBuilder = $urlBuilder;
    }

    public function execute()
    {
        //JSON response object
        $result = $this->resultJsonFactory->create();
        //Get product ID from Ajax request
        $productId = (int) $this->getRequest()->getParam('product_id');
        // Get the requested page number from the AJAX request, default to page 1
        $page = (int) $this->getRequest()->getParam('page', 1);
        $pageSize = 10; // Define how many feedbacks to show per page

        if (!$productId) {
            return $result->setData([
                'success' => false,
                'message' => 'Missing product ID.'
            ]);
        }

        try {
            //Load feedbacks for the given product ID
            $collection = $this->collectionFactory->create()
                ->addFieldToFilter('product_id', $productId)
                ->setOrder('created_at', 'DESC')
                ->setPageSize($pageSize) // Limit the number of results
                ->setCurPage($page);     // page offset

            $feedbacks = [];
            //Loop through the feedbacks and prepare response array
            foreach ($collection as $item) {
                $feedbacks[] = [
                    'rating' => (int)$item->getRating(),
                    'comment' => $item->getComment(),
                    'image' => $item->getImage()
                        ? $this->getImageUrl($item->getImage())
                        : ''
                ];
            }

            return $result->setData([
                'success' => true,
                'feedbacks' => $feedbacks,
                'total_pages' => $collection->getLastPageNumber(), // Total number of pages
                'current_page' => (int)$collection->getCurPage()  // The current page number
            ]);

        } catch (\Exception $e) {
            return $result->setData([
                'success' => false,
                'message' => 'Error loading feedbacks: ' . $e->getMessage()
            ]);
        }
    }

    protected function getImageUrl($image)
    {
        return $this->urlBuilder->getBaseUrl(['_type' => UrlInterface::URL_TYPE_MEDIA])
            . ltrim($image, '/'); // returns full URL to the relative path feedback_images/file.jpg
    }
}