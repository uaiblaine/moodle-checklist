my $old = <<'OLD';
        require_capability('mod/checklist:updateown', $context);

OLD
chop $old;
my $new = <<'NEW';

NEW
chop $new;
s/\Q$old\E/$new/ or die "X02 did not match";
