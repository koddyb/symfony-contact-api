<?php

namespace App\Controller;

use App\Entity\Contact;
use App\Repository\ContactRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Exception\JsonException;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Validator\Validator\ValidatorInterface;

final class ContactController extends AbstractController
{
    #[Route('/contact', name: 'contact_create', methods: ['POST'])]
    public function create(
        Request $request,
        EntityManagerInterface $em,
        ContactRepository $contactRepository,
        ValidatorInterface $validator,
    ): JsonResponse {
        $contact = new Contact();

        $error = $this->fillAndValidate($contact, $request, $validator);
        if ($error !== null) {
            return $error;
        }

        //le mm contat sur les emel prevenfdent
        $lastContact = $contactRepository->findOneBy(
            ['email' => $contact->email],
            ['dateOfCreation' => 'DESC'],
        );

        if ($lastContact !== null && $lastContact->getDateOfCreation() > new \DateTimeImmutable('-1 minute')) {
            return $this->json(
                ['error' => 'Too many request : attendte 1min pour un contact avec la meme addresse'],
                Response::HTTP_TOO_MANY_REQUESTS,
            );
        }

        $em->persist($contact);
        $em->flush();

        return $this->json($contact, Response::HTTP_CREATED);
    }

    #[Route('/contact/{id}', name: 'contact_show', methods: ['GET'])]
    public function show(int $id, ContactRepository $contactRepository): JsonResponse
    {
        $contact = $contactRepository->find($id);

        if ($contact === null) {
            return $this->json(['error' => "Le contact n'a pas été trouvé"], Response::HTTP_NOT_FOUND);
        }

        return $this->json($contact);
    }

    #[Route('/contact/{id}', name: 'contact_update', methods: ['PATCH'])]
    public function update(
        int $id,
        Request $request,
        EntityManagerInterface $em,
        ContactRepository $contactRepository,
        ValidatorInterface $validator,
    ): JsonResponse {
        $contact = $contactRepository->find($id);

        if ($contact === null) {
            return $this->json(['error' => "Le contact n'a pas été trouvé"], Response::HTTP_NOT_FOUND);
        }

        $error = $this->fillAndValidate($contact, $request, $validator);
        if ($error !== null) {
            return $error;
        }

        $em->flush();

        return $this->json($contact);
    }

    private function fillAndValidate(Contact $contact, Request $request, ValidatorInterface $validator): ?JsonResponse
    {
        try {
            $data = $request->toArray();
        } catch (JsonException) {
            return $this->json(['error' => 'Invalid JSON'], Response::HTTP_BAD_REQUEST);
        }

        $errors = [];

        foreach (['email', 'object', 'content'] as $field) {
            $value = $data[$field] ?? null;

            if ($value !== null && !is_string($value)) {
                $errors[$field] = 'This value must be a string.';
            } else {
                $contact->$field = $value;
            }
        }

   
        foreach ($validator->validate($contact) as $violation) {
            $errors[$violation->getPropertyPath()] ??= $violation->getMessage();
        }

        if ($errors !== []) {
            return $this->json(['errors' => $errors], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        return null;
    }
}
