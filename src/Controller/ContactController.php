<?php

namespace App\Controller;

use App\Controller\LegacyController as AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;

use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;

use App\Entity\Contact;
use App\Entity\News;
use App\Form\Type\RecaptchaType;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;

class ContactController extends AbstractController
{
    /**
     * @Route("lien-he", name="contact")
     */
    public function indexAction(Request $request, MailerInterface $mailer)
    {
        $contact = new Contact();

        $form = $this->createFormBuilder($contact)
            ->add('name', TextType::class, array('label' => 'label.author'))
            ->add('email', EmailType::class, array('label' => 'label.author_email', 'required' => false))
            ->add('phone', TextType::class, array('label' => 'label.phone'))
            ->add('contents', TextareaType::class, array(
                'label' => 'label.content',
                'attr' => array('rows' => '7')
            ))
            ->add('recaptcha', RecaptchaType::class)
            ->getForm();

        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $contact->setSourcePage('/lien-he');
            if (!$contact->getTitle()) {
                $contact->setTitle('Liên hệ tư vấn từ trang /lien-he');
            }
            if ($contact->getEmail() === null) {
                $contact->setEmail('');
            }

            $em = $this->getDoctrine()->getManager();
            $em->persist($contact);
            $em->flush();

            if (null === $contact->getId()) {
                $this->addFlash(
                    'error',
                    $this->get('translator')->trans('contact.message.error')
                );

                return $this->render('contact/index.html.twig', [
                    'form' => $form->createView(),
                ]);
            } else {
                $this->addFlash(
                    'notice',
                    $this->get('translator')->trans('contact.message.success')
                );

                try {
                    $message = (new Email())
                        ->subject($this->get('translator')->trans('contact.email.title', ['%siteName%' => $this->get('settings_manager')->get('siteName')]))
                        ->from(new Address('hotro.xaydungminhduy@gmail.com', (string) $this->get('settings_manager')->get('siteName')))
                        ->to($this->get('settings_manager')->get('emailContact'))
                        ->html(
                            $this->renderView(
                                'Emails/contact.html.twig',
                                array(
                                    'name' => $form->get('name')->getData(),
                                    'phone' => $form->get('phone')->getData(),
                                    'email' => (string) $form->get('email')->getData(),
                                    'body' => $form->get('contents')->getData()
                                )
                            )
                        )
                    ;

                    $mailer->send($message);
                } catch (\Throwable $e) {
                    // Lead is already saved safely in the contact table.
                }

                return $this->redirectToRoute('contact');
            }
        }

        $breadcrumbs = $this->get("white_october_breadcrumbs");
        $breadcrumbs->addItem("home", $this->generateUrl("homepage"));
        $breadcrumbs->addItem('contactus');

        $post = $this->getDoctrine()
            ->getRepository(News::class)
            ->findOneBy(
                array('url' => 'lien-he')
            );

        return $this->render('contact/index.html.twig', [
            'form' => $form->createView(),
            'post' => $post
        ]);
    }

    /**
     * AJAX endpoint for contextual lead-capture popups (e.g. /chi-phi-xay-dung quote modal).
     * Persists directly into the existing `contact` table with `sourcePage` attribution.
     *
     * @Route("/api/contact/quick-quote", name="contact_quick_quote", methods={"POST"})
     */
    public function quickQuoteAction(Request $request, MailerInterface $mailer): JsonResponse
    {
        $payload = [];
        $contentType = (string) $request->headers->get('Content-Type', '');
        if (stripos($contentType, 'application/json') !== false) {
            $decoded = json_decode((string) $request->getContent(), true);
            if (is_array($decoded)) {
                $payload = $decoded;
            }
        } else {
            $payload = $request->request->all();
        }

        // Silent honeypot trap for bots
        if (!empty($payload['website'])) {
            return new JsonResponse([
                'ok' => true,
                'message' => 'Cảm ơn bạn! Yêu cầu của bạn đã được ghi nhận.',
            ]);
        }

        $token = (string) ($payload['_token'] ?? '');
        if (!$this->isCsrfTokenValid('quick_quote', $token)) {
            return new JsonResponse([
                'ok' => false,
                'message' => 'Phiên làm việc đã hết hạn, vui lòng tải lại trang và thử lại.',
            ], 403);
        }

        $name = trim(strip_tags((string) ($payload['name'] ?? '')));
        $phone = trim(strip_tags((string) ($payload['phone'] ?? '')));
        $contents = trim(strip_tags((string) ($payload['contents'] ?? '')));
        $title = trim(strip_tags((string) ($payload['title'] ?? 'Yêu cầu bảng giá chi tiết')));
        $sourcePage = trim(strip_tags((string) ($payload['sourcePage'] ?? '/chi-phi-xay-dung')));

        if (mb_strlen($name) < 2 || mb_strlen($name) > 120) {
            return new JsonResponse([
                'ok' => false,
                'field' => 'name',
                'message' => 'Vui lòng nhập họ và tên của bạn (tối thiểu 2 ký tự).',
            ], 422);
        }

        $digitsOnly = preg_replace('/\D+/', '', $phone);
        if (strlen((string) $digitsOnly) < 9 || strlen((string) $digitsOnly) > 12) {
            return new JsonResponse([
                'ok' => false,
                'field' => 'phone',
                'message' => 'Vui lòng nhập số điện thoại hợp lệ (9–12 chữ số).',
            ], 422);
        }

        if ($contents === '') {
            $contents = 'Khách hàng yêu cầu gửi bảng giá chi tiết từ công cụ dự toán.';
        }

        if (mb_strlen($sourcePage) > 250) {
            $sourcePage = mb_substr($sourcePage, 0, 250);
        }
        if ($sourcePage === '') {
            $sourcePage = '/chi-phi-xay-dung';
        }

        $contact = new Contact();
        $contact->setName($name);
        $contact->setPhone($phone);
        $contact->setEmail('');
        $contact->setTitle(mb_substr($title, 0, 250));
        $contact->setContents($contents);
        $contact->setSourcePage($sourcePage);

        $em = $this->getDoctrine()->getManager();
        $em->persist($contact);
        $em->flush();

        try {
            $siteName = (string) $this->get('settings_manager')->get('siteName');
            $adminEmail = (string) $this->get('settings_manager')->get('emailContact');
            if ($adminEmail !== '') {
                $message = (new Email())
                    ->subject('[Dự toán chi phí] ' . $name . ' - ' . $phone)
                    ->from(new Address('hotro.xaydungminhduy@gmail.com', $siteName ?: 'Xây Dựng Minh Duy'))
                    ->to($adminEmail)
                    ->html(
                        $this->renderView('Emails/contact.html.twig', [
                            'name' => $name,
                            'phone' => $phone,
                            'email' => 'Nguồn: ' . $sourcePage,
                            'body' => nl2br(htmlspecialchars($contents, ENT_QUOTES, 'UTF-8')),
                        ])
                    );
                $mailer->send($message);
            }
        } catch (\Throwable $e) {
            // Do not fail lead submission if mail transport is unavailable locally.
        }

        return new JsonResponse([
            'ok' => true,
            'id' => $contact->getId(),
            'message' => 'Đã ghi nhận yêu cầu! Kỹ sư Xây Dựng Minh Duy sẽ liên hệ và gửi bảng báo giá chi tiết cho bạn trong thời gian sớm nhất.',
        ]);
    }
}
