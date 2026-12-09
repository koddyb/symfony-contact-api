<?php

namespace App\Entity;

use App\Repository\ContactRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: ContactRepository::class)]
#[ORM\HasLifecycleCallbacks]
class Contact
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column]
    private \DateTimeImmutable $dateOfCreation;

    #[ORM\Column]
    private \DateTimeImmutable $dateOfUpdate;

    #[ORM\Column(length: 255, nullable: false)]
    #[Assert\NotNull]
    #[Assert\Email]
    #[Assert\Length(max: 255)]
    public ?string $email = null;

    #[ORM\Column(length: 50, nullable: false)]
    #[Assert\NotNull]
    #[Assert\Length(min: 10, max: 50)]
    public ?string $object = null;

    #[ORM\Column(type: 'text', nullable: false)]
    #[Assert\NotNull]
    #[Assert\Length(min: 10, max: 5000)]
    public ?string $content = null;

    #[ORM\PrePersist]
    public function onPrePersist(): void
    {
        $now = new \DateTimeImmutable();
        $this->dateOfCreation = $now;
        $this->dateOfUpdate = $now;
    }

    #[ORM\PreUpdate]
    public function onPreUpdate(): void
    {
        $this->dateOfUpdate = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getDateOfCreation(): \DateTimeImmutable
    {
        return $this->dateOfCreation;
    }

    public function getDateOfUpdate(): \DateTimeImmutable
    {
        return $this->dateOfUpdate;
    }
}
