<?php

namespace App\Entity;

use App\Repository\WatchlistItemRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: WatchlistItemRepository::class)]
#[ORM\UniqueConstraint(name: 'uniq_watchlist_user_movie', columns: ['user_id', 'movie_id'])]
#[UniqueEntity(fields: ['user', 'movie'], message: 'Ce film est déjà dans votre watchlist.')]
class WatchlistItem
{
    public const STATUS_TO_WATCH = 'a_voir';
    public const STATUS_SEEN = 'vu';
    public const STATUSES = [
        'À voir' => self::STATUS_TO_WATCH,
        'Déjà vu' => self::STATUS_SEEN,
    ];

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 10)]
    #[Assert\NotBlank(message: 'Le statut est obligatoire.')]
    #[Assert\Choice(choices: [self::STATUS_TO_WATCH, self::STATUS_SEEN], message: 'Statut invalide.')]
    private ?string $status = self::STATUS_TO_WATCH;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    #[Assert\Length(max: 500, maxMessage: 'La note ne peut pas dépasser {{ limit }} caractères.')]
    private ?string $note = null;

    #[ORM\Column]
    private ?\DateTimeImmutable $addedAt = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?User $user = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?Movie $movie = null;

    public function __construct()
    {
        $this->addedAt = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getStatus(): ?string
    {
        return $this->status;
    }

    public function setStatus(?string $status): static
    {
        $this->status = $status;

        return $this;
    }

    public function isSeen(): bool
    {
        return $this->status === self::STATUS_SEEN;
    }

    public function toggleStatus(): static
    {
        $this->status = $this->isSeen() ? self::STATUS_TO_WATCH : self::STATUS_SEEN;

        return $this;
    }

    public function getStatusLabel(): string
    {
        return $this->isSeen() ? 'Déjà vu' : 'À voir';
    }

    public function getNote(): ?string
    {
        return $this->note;
    }

    public function setNote(?string $note): static
    {
        $this->note = $note;

        return $this;
    }

    public function getAddedAt(): ?\DateTimeImmutable
    {
        return $this->addedAt;
    }

    public function getUser(): ?User
    {
        return $this->user;
    }

    public function setUser(?User $user): static
    {
        $this->user = $user;

        return $this;
    }

    public function getMovie(): ?Movie
    {
        return $this->movie;
    }

    public function setMovie(?Movie $movie): static
    {
        $this->movie = $movie;

        return $this;
    }
}
