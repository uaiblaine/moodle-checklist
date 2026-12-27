my $old = <<'OLD';

                && (string)$linkurl === (string)$item->linkurl
OLD
chop $old;
my $new = <<'NEW';

NEW
chop $new;
s/\Q$old\E/$new/ or die "L02 did not match";
