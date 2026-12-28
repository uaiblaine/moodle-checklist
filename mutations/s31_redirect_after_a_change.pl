my $old = <<'OLD';
            if ($next && !$embedded) {
OLD
chop $old;
my $new = <<'NEW';
            if (false) {
NEW
chop $new;
s/\Q$old\E/$new/ or die "S31 did not match";
