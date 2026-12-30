<?php

namespace App\Entity;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Delete;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Patch;
use ApiPlatform\Metadata\Post;
use App\Dto\VocabularySheetUpdateInput;
use App\Repository\VocabularySheetRepository;
use App\State\CurrentUserProcessor;
use App\State\VocabularySheetUpdateProcessor;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Attribute\Groups;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: VocabularySheetRepository::class)]
#[ORM\HasLifecycleCallbacks]
#[ApiResource(
    operations: [
        new GetCollection(
            normalizationContext: ['groups' => ['sheet:list']],
            security: "is_granted('ROLE_USER')",
        ),
        new Get(security: "is_granted('ROLE_USER') and object.getAuthor() == user"),
        new Post(security: "is_granted('ROLE_USER')", processor: CurrentUserProcessor::class),
        new Patch(
            security: "is_granted('ROLE_USER') and object.getAuthor() == user",
            input: VocabularySheetUpdateInput::class,
            processor: VocabularySheetUpdateProcessor::class,
        ),
        new Delete(security: "is_granted('ROLE_USER') and object.getAuthor() == user"),
    ],
    normalizationContext: ['groups' => ['sheet:read']],
    denormalizationContext: ['groups' => ['sheet:write']],
    order: ['createdAt' => 'DESC'],
)]
class VocabularySheet
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['sheet:list', 'sheet:read'])]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    #[Assert\NotBlank]
    #[Assert\Length(max: 255)]
    #[Groups(['sheet:list', 'sheet:read', 'sheet:write'])]
    private ?string $title = null;

    #[ORM\Column]
    #[Groups(['sheet:list', 'sheet:read'])]
    private ?\DateTimeImmutable $createdAt = null;

    #[ORM\ManyToOne(inversedBy: 'vocabularySheets')]
    #[ORM\JoinColumn(nullable: false)]
    private ?User $author = null;

    /**
     * @var Collection<int, VocabularyItem>
     */
    #[ORM\OneToMany(targetEntity: VocabularyItem::class, mappedBy: 'sheet', cascade: ['persist', 'remove'], orphanRemoval: true, fetch: 'EXTRA_LAZY')]
    #[ORM\OrderBy(['id' => 'ASC'])]
    #[Assert\Valid]
    #[Groups(['sheet:read', 'sheet:write'])]
    private Collection $items;

    public function __construct()
    {
        $this->items = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getTitle(): ?string
    {
        return $this->title;
    }

    public function setTitle(string $title): static
    {
        $this->title = $title;

        return $this;
    }

    public function getCreatedAt(): ?\DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function setCreatedAt(\DateTimeImmutable $createdAt): static
    {
        $this->createdAt = $createdAt;

        return $this;
    }

    public function getAuthor(): ?User
    {
        return $this->author;
    }

    public function setAuthor(?User $author): static
    {
        $this->author = $author;

        return $this;
    }

    /**
     * @return Collection<int, VocabularyItem>
     */
    public function getItems(): Collection
    {
        return $this->items;
    }

    #[Groups(['sheet:list'])]
    public function getItemsCount(): int
    {
        return $this->items->count();
    }

    public function addItem(VocabularyItem $item): static
    {
        if (!$this->items->contains($item)) {
            $this->items->add($item);
            $item->setSheet($this);
        }

        return $this;
    }

    public function removeItem(VocabularyItem $item): static
    {
        if ($this->items->removeElement($item)) {
            // set the owning side to null (unless already changed)
            if ($item->getSheet() === $this) {
                $item->setSheet(null);
            }
        }

        return $this;
    }

    #[ORM\PrePersist]
    public function prePersist(): void
    {
        $this->createdAt = new \DateTimeImmutable();
    }
}
