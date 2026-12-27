my $old = <<'OLD';
{{ CONTENT_OTHERDATA.items['<% itemid %>'].studentcomment.studentname }}
OLD
chop $old;
my $new = <<'NEW';
<% studentname %>
NEW
chop $new;
s/\Q$old\E/$new/ or die "H did not match";
