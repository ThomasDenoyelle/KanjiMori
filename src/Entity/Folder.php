<?php

namespace App\Entity;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Delete;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Patch;
use ApiPlatform\Metadata\Post;
use App\Repository\FolderRepository;
use App\State\CurrentUserProcessor;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Doctrine\ORM\Mapping\HasLifecycleCallbacks;
use Symfony\Component\Serializer\Attribute\Groups;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: FolderRepository::class)]
#[HasLifecycleCallbacks]
#[ApiResource(
    operations: [
        new Post(
            security: "is_granted('ROLE_USER')",
            securityPostDenormalize: 'object.canBeSavedBy(user)',
            processor: CurrentUserProcessor::class,
        ),
        new Get(security: "is_granted('ROLE_USER') and object.isAccessibleBy(user)"),
        new GetCollection(security: "is_granted('ROLE_USER')"),
        new Patch(
            security: "is_granted('ROLE_USER') and object.getAuthor() == user",
            securityPostDenormalize: 'object.canBeSavedBy(user)',
            processor: CurrentUserProcessor::class,
        ),
        new Delete(security: "is_granted('ROLE_USER') and object.getAuthor() == user"),
    ],
    normalizationContext: ['groups' => ['folder:read']],
    denormalizationContext: ['groups' => ['folder:write']],
)]
class Folder
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['folder:read', 'user:read'])]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    #[Groups(['folder:read', 'folder:write', 'user:read'])]
    #[Assert\NotBlank(normalizer: 'trim')]
    #[Assert\Length(max: 255)]
    private ?string $title = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    #[Groups(['folder:read', 'folder:write'])]
    private ?string $description = null;

    #[ORM\Column]
    #[Groups(['folder:read'])]
    private ?\DateTimeImmutable $createdAt = null;

    #[ORM\Column(nullable: true)]
    #[Groups(['folder:read'])]
    private ?\DateTimeImmutable $updatedAt = null;

    #[ORM\Column]
    #[Groups(['folder:read', 'folder:write'])]
    private ?bool $isPublic = false;

    #[ORM\ManyToOne(inversedBy: 'folders')]
    #[ORM\JoinColumn(nullable: false)]
    #[Groups(['folder:read'])]
    private ?User $author = null;

    /**
     * @var Collection<int, Quiz>
     */
    #[ORM\ManyToMany(targetEntity: Quiz::class, inversedBy: 'folders')]
    #[Groups(['folder:read', 'folder:write'])]
    private Collection $quizzes;

    /**
     * @var Collection<int, User>
     */
    #[ORM\ManyToMany(targetEntity: User::class, inversedBy: 'sharedFolders')]
    #[Groups(['folder:read'])]
    private Collection $members;

    #[ORM\ManyToOne(targetEntity: self::class, inversedBy: 'children')]
    #[ORM\JoinColumn(nullable: true, onDelete: 'CASCADE')]
    #[Groups(['folder:read', 'folder:write'])]
    private ?self $parent = null;

    /**
     * @var Collection<int, self>
     */
    #[ORM\OneToMany(targetEntity: self::class, mappedBy: 'parent', cascade: ['persist', 'remove'])]
    #[Groups(['folder:read'])]
    private Collection $children;

    public function __construct()
    {
        $this->quizzes = new ArrayCollection();
        $this->members = new ArrayCollection();
        $this->children = new ArrayCollection();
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

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(?string $description): static
    {
        $this->description = $description;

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

    public function getUpdatedAt(): ?\DateTimeImmutable
    {
        return $this->updatedAt;
    }

    public function setUpdatedAt(?\DateTimeImmutable $updatedAt): static
    {
        $this->updatedAt = $updatedAt;

        return $this;
    }

    public function isPublic(): ?bool
    {
        return $this->isPublic;
    }

    /**
     * Pour l'API : sans ce getter, le serializer ne trouve pas comment lire « isPublic »
     * et retire le champ des réponses, sans erreur.
     */
    public function getIsPublic(): ?bool
    {
        return $this->isPublic;
    }

    /**
     * Les sous-dossiers suivent toujours leur parent. Un dossier privé n'a plus de membres.
     */
    public function setIsPublic(bool $isPublic): static
    {
        $this->isPublic = $isPublic;

        if (!$isPublic) {
            $this->members->clear();
        }

        foreach ($this->children as $child) {
            $child->setIsPublic($isPublic);
        }

        return $this;
    }

    #[ORM\PrePersist]
    public function setCreatedAtValue(): void
    {
        $this->createdAt = new \DateTimeImmutable();
    }

    #[ORM\PreUpdate]
    public function setUpdatedAtValue(): void
    {
        $this->updatedAt = new \DateTimeImmutable();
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
     * @return Collection<int, Quiz>
     */
    public function getQuizzes(): Collection
    {
        return $this->quizzes;
    }

    public function addQuiz(Quiz $quiz): static
    {
        if (!$this->quizzes->contains($quiz)) {
            $this->quizzes->add($quiz);
        }

        return $this;
    }

    public function removeQuiz(Quiz $quiz): static
    {
        $this->quizzes->removeElement($quiz);

        return $this;
    }

    /**
     * @return Collection<int, User>
     */
    public function getMembers(): Collection
    {
        return $this->members;
    }

    public function addMember(User $member): static
    {
        if (!$this->members->contains($member)) {
            $this->members->add($member);
        }

        return $this;
    }

    public function removeMember(User $member): static
    {
        $this->members->removeElement($member);

        return $this;
    }

    public function getParent(): ?self
    {
        return $this->parent;
    }

    public function setParent(?self $parent): static
    {
        $this->parent = $parent;

        return $this;
    }

    /**
     * @return Collection<int, self>
     */
    public function getChildren(): Collection
    {
        return $this->children;
    }

    public function addChild(self $child): static
    {
        if (!$this->children->contains($child)) {
            $this->children->add($child);
            $child->setParent($this);
        }

        return $this;
    }

    public function removeChild(self $child): static
    {
        if ($this->children->removeElement($child)) {
            // set the owning side to null (unless already changed)
            if ($child->getParent() === $this) {
                $child->setParent(null);
            }
        }

        return $this;
    }

    public function getRootFolder(): self
    {
        $current = $this;
        while (null !== $current->getParent()) {
            $current = $current->getParent();
        }

        return $current;
    }

    public function isAccessibleBy(User $user): bool
    {
        if ($this->isPublic() || $this->getAuthor() === $user) {
            return true;
        }

        if ($this->getMembers()->contains($user)) {
            return true;
        }

        $root = $this->getRootFolder();
        if ($root->isPublic() || $root->getAuthor() === $user || $root->getMembers()->contains($user)) {
            return true;
        }

        return false;
    }

    /**
     * Vérifie les relations envoyées par le client (appelé par securityPostDenormalize,
     * donc APRÈS la désérialisation du JSON et AVANT l'enregistrement).
     * - on ne peut ranger un dossier que dans un de SES dossiers ;
     * - on ne peut y mettre que des quiz auxquels on a accès.
     */
    public function canBeSavedBy(User $user): bool
    {
        if (null !== $this->parent && $this->parent->getAuthor() !== $user) {
            return false;
        }

        foreach ($this->quizzes as $quiz) {
            if (!$quiz->isAccessibleBy($user)) {
                return false;
            }
        }

        return true;
    }
}
