<?php
namespace App\Entity;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;
#[ORM\Entity]
#[ORM\Table(name: 'customer_address')]
#[ORM\Index(name: 'idx_address_user', columns: ['user_id'])]
class Address
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column] private ?int $id = null;
    #[ORM\ManyToOne(targetEntity: User::class)] #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')] private ?User $user = null;
    #[ORM\Column(length: 100)] #[Assert\NotBlank] private string $label = '';
    #[ORM\Column(length: 100)] #[Assert\NotBlank] private string $recipient = '';
    #[ORM\Column(length: 200)] #[Assert\NotBlank] private string $street = '';
    #[ORM\Column(length: 100)] #[Assert\NotBlank] private string $city = '';
    #[ORM\Column(length: 20)] private string $postalCode = '';
    #[ORM\Column(length: 100)] private string $country = 'Tunisia';
    #[ORM\Column] private bool $isDefault = false;
    public function getId(): ?int { return $this->id; }
    public function getUser(): ?User { return $this->user; }
    public function setUser(?User $v): static { $this->user = $v; return $this; }
    public function getLabel(): string { return $this->label; }
    public function setLabel(string $v): static { $this->label = $v; return $this; }
    public function getRecipient(): string { return $this->recipient; }
    public function setRecipient(string $v): static { $this->recipient = $v; return $this; }
    public function getStreet(): string { return $this->street; }
    public function setStreet(string $v): static { $this->street = $v; return $this; }
    public function getCity(): string { return $this->city; }
    public function setCity(string $v): static { $this->city = $v; return $this; }
    public function getPostalCode(): string { return $this->postalCode; }
    public function setPostalCode(string $v): static { $this->postalCode = $v; return $this; }
    public function getCountry(): string { return $this->country; }
    public function setCountry(string $v): static { $this->country = $v; return $this; }
    public function isDefault(): bool { return $this->isDefault; }
    public function setIsDefault(bool $v): static { $this->isDefault = $v; return $this; }
}
