my $old = <<'OLD';
$this->mode == self::MODE_OWN && $progress->waiting
OLD
chop $old;
my $new = <<'NEW';
$progress->waiting
NEW
chop $new;
s/\Q$old\E/$new/ or die "S32 did not match";
