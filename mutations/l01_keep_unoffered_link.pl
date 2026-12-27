my $old = <<'OLD';
                $linkcourseid = $currentcourseid;

OLD
chop $old;
my $new = <<'NEW';

NEW
chop $new;
s/\Q$old\E/$new/ or die "L01 did not match";
