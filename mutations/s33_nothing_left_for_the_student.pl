my $old = <<'OLD';

                && !array_filter($counted, [$this, 'is_left']),
OLD
chop $old;
my $new = <<'NEW';
,
NEW
chop $new;
s/\Q$old\E/$new/ or die "S33 did not match";
