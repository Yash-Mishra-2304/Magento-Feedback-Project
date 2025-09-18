<?php
namespace EMP2407399\ProductFeedback\Controller\Form;

use Magento\Framework\App\Action\Action;
use Magento\Framework\App\Action\Context;
use Magento\Framework\Filesystem;
use Magento\Framework\App\Filesystem\DirectoryList;
use Magento\MediaStorage\Model\File\UploaderFactory;
use Magento\Customer\Model\Session as CustomerSession;
use Magento\Framework\Controller\ResultFactory;
use EMP2407399\ProductFeedback\Model\FeedbackFactory;
use Magento\Framework\UrlInterface;
use Magento\Store\Model\StoreManagerInterface;
use Magento\Framework\Mail\Template\TransportBuilder;
use Magento\Framework\Translate\Inline\StateInterface;
use Magento\Catalog\Api\ProductRepositoryInterface;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\Exception;

class Submit extends Action
{
    protected $customerSession;
    protected $filesystem;
    protected $uploaderFactory;
    protected $feedbackFactory;
    protected $urlBuilder;
    protected $storeManager;
    protected $transportBuilder;
    protected $inlineTranslation;
    protected $productRepository;

    public function __construct(
        Context $context,
        Filesystem $filesystem,
        CustomerSession $customerSession,
        UploaderFactory $uploaderFactory,
        FeedbackFactory $feedbackFactory,
        UrlInterface $urlBuilder,
        StoreManagerInterface $storeManager,
        TransportBuilder $transportBuilder,
        StateInterface $inlineTranslation,
        ProductRepositoryInterface $productRepository,
    ) {
        parent::__construct($context);
        $this->filesystem = $filesystem;
        $this->customerSession = $customerSession;
        $this->uploaderFactory = $uploaderFactory;
        $this->feedbackFactory = $feedbackFactory;
        $this->urlBuilder = $urlBuilder;
        $this->storeManager = $storeManager;
        $this->transportBuilder = $transportBuilder;
        $this->inlineTranslation = $inlineTranslation;
        $this->productRepository = $productRepository;
        
    }

    public function execute()
    {
        $request = $this->getRequest();
        //Customer login check
        if (!$this->customerSession->isLoggedIn()) {
            return $this->resultFactory->create(ResultFactory::TYPE_JSON)->setData([
                'success' => false,
                'message' => 'You must be logged in to submit feedback.'
            ]);
        }

        if ($request->isPost()) {
            //Fetch POST data and sanitize it
            $rating = (int) $request->getParam('rating');
            $comment = trim($request->getParam('comment'));
            $productId = (int) $request->getParam('product_id');
            // Check hidden input field for valid product id
            try {
                $product = $this->productRepository->getById($productId);
                // Check if the product is actually enabled and visible.
                if (!$product->isVisibleInCatalog() || !$product->isVisibleInSiteVisibility()) {
                    throw new NoSuchEntityException(__('Product is not available.'));
                }
            } catch (NoSuchEntityException $e) {
                // In case the product does not exist
                return $this->resultFactory->create(ResultFactory::TYPE_JSON)->setData([
                    'success' => false,
                    'message' => 'Invalid product specified.'
                ]);
            }
            //Server side validation for comment length
            if (strlen($comment) < 50) {
                return $this->resultFactory->create(ResultFactory::TYPE_JSON)->setData([
                    'success' => false,
                    'message' => 'Comment must be at least 50 characters long.'
                ]);
            }

            $imagePath = null;
            //Image upload handling
            if (isset($_FILES['image']) && $_FILES['image']['tmp_name']) {
                try {
                     //Image size validation
                    $maxSizeInBytes = 1024 * 1024; // 1MB
                    if ($_FILES['image']['size'] > $maxSizeInBytes) {
                        return $this->resultFactory->create(ResultFactory::TYPE_JSON)->setData([
                            'success' => false,
                            'message' => 'Image size must be under 1MB.'
                        ]);
                    }
                    $uploader = $this->uploaderFactory->create(['fileId' => 'image']);
                    $uploader->setAllowedExtensions(['jpg', 'jpeg', 'gif', 'png']);
                    $uploader->setAllowRenameFiles(true);
                    $uploader->setFilesDispersion(false);
                    $mediaDirectory = $this->filesystem->getDirectoryRead(DirectoryList::MEDIA);
                    $result = $uploader->save($mediaDirectory->getAbsolutePath('feedback_images'));

                    if ($result['file']) {
                        //Store the relative image path
                        $imagePath = 'feedback_images/' . $result['file'];
                    }
                } catch (\Exception $e) {
                    return $this->resultFactory->create(ResultFactory::TYPE_JSON)->setData([
                        'success' => false,
                        'message' => 'Image upload failed.'
                    ]);
                }
            }

            try {
                $customer = $this->customerSession->getCustomer();
                $customerEmail = $customer->getEmail();
                $customerName = $customer->getFirstname();

                //Save the data to the databse table
                $feedback = $this->feedbackFactory->create();
                $feedback->setCustomerId($customer->getId());
                $feedback->setProductId($productId);
                $feedback->setRating($rating);
                $feedback->setComment($comment);
                $feedback->setImage($imagePath);
                $feedback->save();

                //Send thank-you email
                $this->inlineTranslation->suspend();

                $store = $this->storeManager->getStore();
                $productUrl = $this->urlBuilder->getUrl('catalog/product/view', ['id' => $productId]);
                $product = $this->productRepository->getById($productId);
                $productName = $product->getName();

                $transport = $this->transportBuilder
                    ->setTemplateIdentifier('product_feedback_thank_you') 
                    ->setTemplateOptions([
                        'area' => \Magento\Framework\App\Area::AREA_FRONTEND,
                        'store' => $store->getId(),
                    ])
                    //Data to be shown in the email template
                    ->setTemplateVars([
                        'customer_name' => $customerName,
                        'product_name' => $productName, 
                        'product_url' => $productUrl,
                        'rating' => $rating,
                        'comment' => $comment,
                        'image_url' => $imagePath ? $this->urlBuilder->getBaseUrl(['_type' => UrlInterface::URL_TYPE_MEDIA]) . $imagePath : null,
                    ])
                    ->setFromByScope(['name' => 'Store Owner', 'email' => 'owner@example.com'])
                    ->addTo($customerEmail, $customerName)
                    ->getTransport();

                $transport->sendMessage();
                $this->inlineTranslation->resume();
                //Frontend controller needs to return JSON response to AJAX request
                return $this->resultFactory->create(ResultFactory::TYPE_JSON)->setData([
                    'success' => true,
                    'feedback' => [
                        'rating' => $rating,
                        'comment' => $comment,
                        'image' => $imagePath
                            ? $this->urlBuilder->getBaseUrl(['_type' => UrlInterface::URL_TYPE_MEDIA]) . $imagePath
                            : null
                    ]
                ]);
            } catch (\Exception $e) {
                return $this->resultFactory->create(ResultFactory::TYPE_JSON)->setData([
                    'success' => false,
                    'message' => 'Error saving feedback: ' . $e->getMessage()
                ]);
            }
        }

        return $this->resultFactory->create(ResultFactory::TYPE_JSON)->setData([
            'success' => false,
            'message' => 'Invalid request.'
        ]);
    }
}